<?php

namespace App\Livewire\Admin\Certificates;

use App\Livewire\Traits\WithMediaPicker;
use App\Models\CertificateTemplate;
use App\Support\CertificateSchema;
use Livewire\Component;

/**
 * Admin → Certificates → Templates → Edit: name, active flag and the settings
 * of the latest template version (signatures, QR, header text…).
 *
 * Background, form fields and PDF layout are not editable here: developers
 * add a new version in resources/certificate-templates/{type}/ and deploy.
 */
class TemplateForm extends Component
{
    use WithMediaPicker;

    public CertificateTemplate $template;

    public string $name = '';

    public bool $is_active = true;

    /** Setting values keyed by setting field key (text values or file ids). */
    public array $settings = [];

    public function mount(CertificateTemplate $template): void
    {
        abort_unless(auth()->user()->can('certificate_template.view'), 403);

        $this->template = $template->load(['courses' => fn ($q) => $q->orderBy('sort_order')->orderBy('name')]);
        $this->name = $template->name;
        $this->is_active = $template->is_active;
        $this->settings = $template->settings ?? [];
    }

    /** Media picker targets are "settings.<key>". */
    public function mediaSelected($field, $id)
    {
        if (str_starts_with($field, 'settings.')) {
            $this->settings[substr($field, 9)] = is_array($id) ? ($id[0] ?? null) : $id;
        }
    }

    public function removeMedia($field, $id = null)
    {
        if (str_starts_with($field, 'settings.')) {
            $this->settings[substr($field, 9)] = null;
        }
    }

    public function save(): void
    {
        abort_unless(auth()->user()->can('certificate_template.manage'), 403);

        $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['boolean'],
            'settings' => ['array'],
            'settings.*' => ['nullable', 'max:1000'],
        ]);

        $this->template->update([
            'name' => trim($this->name),
            'is_active' => $this->is_active,
            'settings' => collect($this->settings)
                ->map(fn ($v) => is_string($v) ? (trim($v) === '' ? null : trim($v)) : $v)
                ->filter(fn ($v) => $v !== null)
                ->all() ?: null,
        ]);

        $this->dispatch('toast', ['type' => 'success', 'message' => 'Template saved']);
    }

    public function render(): mixed
    {
        $type = $this->template->type;

        return view('livewire.admin.certificates.template-form', [
            'settingFields' => collect(CertificateSchema::settingFields($type))->values(),
            'defaultBackground' => CertificateSchema::background($type),
            'previewSections' => CertificateSchema::form($type)['sections'] ?? [],
            'latestVersion' => CertificateSchema::latest($type),
            // Certificates of this template per design version: ['v1' => 12, …]
            'versionCounts' => collect(CertificateSchema::versions($type))->reverse()
                ->mapWithKeys(fn ($v) => [$v => 0])
                ->merge(\App\Models\StudentCertificate::where('type', $type->value)->where('is_current', true)
                    ->selectRaw('template_version, COUNT(*) as total')->groupBy('template_version')
                    ->pluck('total', 'template_version')),
            'canManage' => auth()->user()->can('certificate_template.manage'),
        ])->layout('layouts.admin.admin');
    }
}
