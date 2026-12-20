# Certificate templates

Each certificate type has a folder: `test/`, `course/` and `welder/`. Each version of its design is one file in that folder: `v1.json`, `v2.json`, and so on. These files are the only place a design is defined. Admins can't edit them in the admin panel.

## Making a change: add a new version

1. Copy the latest file to the next number, for example `welder/v1.json` to `welder/v2.json`.
2. Make your changes in the new file. If the background image changes, save it as a **new** image file, for example `public/images/templates/welder-certificate-blank-v2.png`, and set `background` to that path.
3. Deploy.

Once a version has certificates, don't edit its file or overwrite its image. Those certificates are printed from that file and image.

## What changes after you deploy

- New certificates use the latest version.
- Existing certificates keep their own version (`student_certificates.template_version`) and keep printing with it.
- On an existing certificate's page, an admin can click **Update to vN** to move it to the latest version. Values of fields that exist in both versions are kept.

## What a version file contains

| Key | What it is |
|---|---|
| `title` | Display name |
| `background` | Blank certificate image, as a path under `public/` |
| `settings` | Fields admins fill in once per template: signatures, QR code, header text. Each has a `key`, `label` and `type` (`text` or `image`) |
| `form.sections[].fields[]` | The fields of the certificate form. Each has `name`, `label`, `type` (`text`, `date`, `textarea` or `file`), and optionally `source` to fill it automatically |
| `pdf` | Where each value is printed on the background. The format is described in `App\Support\CertificateSchema::pdfLayout()` |

### Sources for automatic filling

- **Student:** `student.full_name`, `student.father_name`, `student.mother_name`, `student.dob`, `student.passport_number`, `student.nid_number`, `student.birth_certificate_number`, `student.photo`
- **Course and enrollment:** `session.course_name`, `session.session_start`, `session.session_end`, `session.institute_name`, `session.institute_code`
- **No `source` needed:** fields named `serial_no`, `roll_no` and `reg_no` are filled from the enrollment.

### Values in `pdf`

- `data.<field>` is a value from the certificate form.
- `settings.<key>` is a value from the template settings.
- A list of values is tried in order, and the first one that isn't empty is printed.
- `text` is printed when the value is empty.

## Adding a new certificate type

1. Add the type to `App\Enums\Certificate\Type`.
2. Create its folder with a `v1.json` file.
3. After you deploy, the template appears on the Templates page. An admin fills in its settings there, then ticks it for the right courses on the Courses page.
