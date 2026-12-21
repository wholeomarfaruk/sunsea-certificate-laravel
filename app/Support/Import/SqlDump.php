<?php

namespace App\Support\Import;

use RuntimeException;

/**
 * Reads the rows of a table from a phpMyAdmin / mysqldump .sql file without
 * running it: every `INSERT INTO `table` (cols) VALUES (…), (…);` is parsed
 * into [column => value] arrays. Strings are unescaped and trimmed; NULL
 * becomes null and the zero date '0000-00-00' becomes null.
 */
class SqlDump
{
    protected string $sql;

    public function __construct(string $path)
    {
        if (! is_file($path)) {
            throw new RuntimeException("SQL file not found: {$path}");
        }

        $this->sql = file_get_contents($path);
    }

    /** @return list<array<string, ?string>> */
    public function rows(string $table): array
    {
        $rows = [];
        $pattern = '/INSERT INTO `'.preg_quote($table, '/').'` \(([^)]*)\) VALUES\s*/';

        preg_match_all($pattern, $this->sql, $matches, PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as $i => [$match, $offset]) {
            $columns = array_map(fn ($c) => trim($c, " `\n\r\t"), explode(',', $matches[1][$i][0]));
            foreach ($this->tuples($offset + strlen($match)) as $values) {
                if (count($values) !== count($columns)) {
                    throw new RuntimeException("Row in `{$table}` has ".count($values).' values for '.count($columns).' columns.');
                }
                $rows[] = array_combine($columns, $values);
            }
        }

        return $rows;
    }

    /** Parses `(…), (…);` starting at $pos. */
    protected function tuples(int $pos): array
    {
        $sql = $this->sql;
        $len = strlen($sql);
        $tuples = [];
        $tuple = null;
        $value = '';
        $quoted = false;
        $inString = false;

        for ($i = $pos; $i < $len; $i++) {
            $ch = $sql[$i];

            if ($inString) {
                if ($ch === '\\' && $i + 1 < $len) {
                    $next = $sql[++$i];
                    $value .= match ($next) {
                        'n' => "\n",
                        'r' => "\r",
                        't' => "\t",
                        '0' => "\0",
                        default => $next,
                    };
                } elseif ($ch === "'" && ($sql[$i + 1] ?? '') === "'") {
                    $value .= "'";
                    $i++;
                } elseif ($ch === "'") {
                    $inString = false;
                } else {
                    $value .= $ch;
                }

                continue;
            }

            if ($tuple === null) {
                if ($ch === '(') {
                    $tuple = [];
                    $value = '';
                    $quoted = false;
                } elseif ($ch === ';') {
                    break;
                }

                continue;
            }

            if ($ch === "'") {
                $inString = true;
                $quoted = true;
                $value = '';
            } elseif ($ch === ',' || $ch === ')') {
                $tuple[] = $this->clean($value, $quoted);
                $value = '';
                $quoted = false;

                if ($ch === ')') {
                    $tuples[] = $tuple;
                    $tuple = null;
                }
            } elseif (! $quoted) {
                $value .= $ch;
            }
        }

        return $tuples;
    }

    protected function clean(string $value, bool $quoted): ?string
    {
        $value = trim($value);

        if (! $quoted && strcasecmp($value, 'NULL') === 0) {
            return null;
        }

        if ($value === '0000-00-00' || $value === '0000-00-00 00:00:00') {
            return null;
        }

        return $value;
    }
}
