<?php

use App\Http\Controllers\Admin\CertificatePdfController;
use App\Http\Controllers\Admin\CompanyPrintController;
use App\Http\Controllers\Admin\FileUploadController;
use Illuminate\Support\Facades\Route;

Route::get('/dashboard', \App\Livewire\Admin\Dashboard\Dashboard::class)->name('dashboard');

//user managements
Route::get('/users', App\Livewire\Admin\Users\Users::class)->name('users');

// Master profiles (customers, employees, vendors, owners, …)
Route::prefix('profiles')->name('profiles.')->group(function () {
    Route::get('/', App\Livewire\Admin\Profiles\ProfileList::class)->name('index');
    Route::get('/types', App\Livewire\Admin\Profiles\ProfileTypes::class)->name('types');
    Route::get('/create', App\Livewire\Admin\Profiles\ProfileForm::class)->name('create');
    Route::get('/{profile}/edit', App\Livewire\Admin\Profiles\ProfileForm::class)->name('edit');
});

// Students, courses, institutes & certificates
Route::prefix('students')->name('students.')->group(function () {
    Route::get('/', App\Livewire\Admin\Students\StudentList::class)->name('index');
    Route::get('/create', App\Livewire\Admin\Students\StudentForm::class)->name('create');
    Route::get('/{profile}', App\Livewire\Admin\Students\StudentShow::class)->name('show');
    Route::get('/{profile}/edit', App\Livewire\Admin\Students\StudentForm::class)->name('edit');
    Route::get('/{profile}/pdf', App\Http\Controllers\Admin\StudentPdfController::class)->name('pdf');
});
Route::prefix('payments')->name('payments.')->group(function () {
    Route::get('/', App\Livewire\Admin\Payments\PaymentList::class)->name('index');
    Route::get('/{payment}/receipt', App\Http\Controllers\Admin\PaymentReceiptController::class)->whereNumber('payment')->withTrashed()->name('receipt');
});
Route::get('/courses', App\Livewire\Admin\Courses\Courses::class)->name('courses');
Route::get('/institutes', App\Livewire\Admin\Institutes\Institutes::class)->name('institutes');
Route::prefix('certificates')->name('certificates.')->group(function () {
    Route::get('/', App\Livewire\Admin\Certificates\CertificateList::class)->name('index');
    Route::get('/create', App\Livewire\Admin\Certificates\CertificateForm::class)->name('create');
    Route::get('/templates', App\Livewire\Admin\Certificates\TemplateList::class)->name('templates');
    Route::get('/templates/{template}/edit', App\Livewire\Admin\Certificates\TemplateForm::class)->whereNumber('template')->name('templates.edit');
    Route::get('/{certificate}/edit', App\Livewire\Admin\Certificates\CertificateForm::class)->name('edit');
    Route::get('/{certificate}/pdf', [CertificatePdfController::class, 'show'])->name('pdf');
    Route::get('/enrollment/{enrollment}/pdf', [CertificatePdfController::class, 'enrollment'])->whereNumber('enrollment')->name('enrollment.pdf');
});
Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/', App\Livewire\Admin\Reports\Reports::class)->name('index');
    Route::get('/export', App\Http\Controllers\Admin\ReportExportController::class)->middleware('throttle:30,1')->name('export');
});

// Profile and Settings
Route::get('/profile', App\Livewire\Admin\Profile\Profile::class)->name('profile');
Route::get('/settings', App\Livewire\Admin\Settings\Settings::class)->name('settings');

//permissions
Route::get('/permissions/roles', App\Livewire\Admin\Permissions\RoleList::class)->name('roles.list');
Route::get('/permissions/role/create', App\Livewire\Admin\Permissions\RoleCreate::class)->name('roles.create');
Route::get('/permissions/role/edit/{id}', App\Livewire\Admin\Permissions\RoleCreate::class)->name('roles.edit');
Route::get('/permissions/panels', App\Livewire\Admin\Permissions\PanelList::class)->name('permissions.panels');

// Site Settings
Route::get('/site-settings', App\Livewire\Admin\SiteSettings\SiteSettings::class)->name('site-settings');
Route::get('/site-settings/countries',  App\Livewire\Admin\Settings\Countries::class)->name('settings.countries');
Route::get('/site-settings/genders',    App\Livewire\Admin\Settings\Genders::class)->name('settings.genders');
Route::get('/site-settings/currencies', App\Livewire\Admin\Settings\Currencies::class)->name('settings.currencies');
Route::get('/site-settings/languages', App\Livewire\Admin\Localization\LanguageList::class)->name('settings.languages');
Route::get('/site-settings/languages/create', App\Livewire\Admin\Localization\LanguageForm::class)->name('settings.languages.create');
Route::get('/site-settings/languages/{id}/edit', App\Livewire\Admin\Localization\LanguageForm::class)->name('settings.languages.edit');
Route::get('/site-settings/company/print', CompanyPrintController::class)->name('company.print');

// Advance
Route::get('/settings/advance/developer-tools', App\Livewire\Admin\DeveloperTools\DeveloperTools::class)->name('settings.advance.developer-tools');
Route::get('/settings/advance/system-health', App\Livewire\Admin\Advance\SystemHealth::class)->name('settings.advance.system-health');
Route::get('/settings/advance/license-configuration', App\Livewire\Admin\Advance\LicenseConfiguration::class)->name('settings.advance.license-configuration');
Route::get('/settings/advance/media', App\Livewire\Admin\Advance\MediaSettings::class)->name('settings.advance.media');
Route::get('/settings/advance/queue-setup', App\Livewire\Admin\Advance\QueueSetup::class)->name('settings.advance.queue-setup');

Route::prefix('settings/advance/sms-configuration')->name('settings.advance.sms-configuration.')->group(function () {
    Route::get('/', App\Livewire\Admin\Sms\Dashboard::class)->name('dashboard');
    Route::get('/configuration', App\Livewire\Admin\Sms\GatewayConfiguration::class)->name('configuration');
    Route::get('/templates', App\Livewire\Admin\Sms\Templates::class)->name('templates');
    Route::get('/logs', App\Livewire\Admin\Sms\MessageLogs::class)->name('logs');
    Route::get('/settings', App\Livewire\Admin\Sms\Settings::class)->name('settings');
    Route::get('/advanced', App\Livewire\Admin\Sms\Advanced::class)->name('advanced');
});

Route::prefix('settings/advance/email-configuration')->name('settings.advance.email-configuration.')->group(function () {
    Route::get('/', App\Livewire\Admin\Email\Providers::class)->name('providers');
    Route::get('/settings', App\Livewire\Admin\Email\Settings::class)->name('settings');
    Route::get('/templates', App\Livewire\Admin\Email\Templates::class)->name('templates');
    Route::get('/testing', App\Livewire\Admin\Email\Testing::class)->name('testing');
    Route::get('/logs', App\Livewire\Admin\Email\Logs::class)->name('logs');
});

Route::prefix('settings/advance/notification-configuration')->name('settings.advance.notification-configuration.')->group(function () {
    Route::get('/', App\Livewire\Admin\Notifications\Dashboard::class)->name('dashboard');
    Route::get('/channels', App\Livewire\Admin\Notifications\Channels::class)->name('channels');
    Route::get('/events', App\Livewire\Admin\Notifications\Events::class)->name('events');
    Route::get('/templates', App\Livewire\Admin\Notifications\Templates::class)->name('templates');
    Route::get('/queue', App\Livewire\Admin\Notifications\Queue::class)->name('queue');
    Route::get('/logs', App\Livewire\Admin\Notifications\Logs::class)->name('logs');
});
Route::post('/push/subscribe', App\Http\Controllers\Admin\PushSubscriptionController::class)->name('push.subscribe');

// Devices — tracked browsers, who's online, IP / device / user blocks
Route::prefix('devices')->name('devices.')->group(function () {
    Route::get('/', App\Livewire\Admin\Devices\DeviceList::class)->name('index');
    Route::get('/active', App\Livewire\Admin\Devices\ActiveNow::class)->name('active');
    Route::get('/blocks', App\Livewire\Admin\Devices\BlockList::class)->name('blocks');
    Route::get('/{device}', App\Livewire\Admin\Devices\DeviceDetail::class)->whereNumber('device')->name('show');
});

// Request Monitor — every request, auto-detected issues, errors, slow endpoints
Route::get('/request-monitor', App\Livewire\Admin\Monitoring\RequestMonitor::class)->name('request-monitor');

// Activity Log
Route::get('/activity-log', App\Livewire\Admin\ActivityLog\ActivityLog::class)->name('activity-log');

//uploads
Route::get('/uploads', App\Livewire\Admin\File\Uploads::class)->name('uploads');
Route::post('/upload', [FileUploadController::class, 'storeAdmin']);
Route::delete('/upload/revert', [FileUploadController::class, 'revertAdmin']);
