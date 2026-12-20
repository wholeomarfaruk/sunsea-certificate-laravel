<?php

namespace App\Livewire\Admin\Certificates;

use App\Models\CertificateTemplate;
use Livewire\Component;

/**
 * Admin → Certificates → Templates: one card per certificate template (test,
 * course, welder). Designs come from resources/certificate-templates/;
 * courses are assigned on the Courses page.
 */
class TemplateList extends Component
{
    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()->can('certificate_template.manage'), 403);

        $template = CertificateTemplate::findOrFail($id);
        $template->update(['is_active' => ! $template->is_active]);

        $this->dispatch('toast', ['type' => 'success', 'message' => $template->name.($template->is_active ? ' activated' : ' deactivated')]);
    }

    public function render(): mixed
    {
        abort_unless(auth()->user()->can('certificate_template.view'), 403);

        $templates = CertificateTemplate::allTypes();
        $templates->load(['courses' => fn ($q) => $q->orderBy('sort_order')->orderBy('name')])->loadCount('certificates');

        return view('livewire.admin.certificates.template-list', [
            'templates' => $templates,
        ])->layout('layouts.admin.admin');
    }
}
