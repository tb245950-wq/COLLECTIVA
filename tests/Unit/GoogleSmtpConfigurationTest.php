<?php

use App\Providers\AppServiceProvider;
use App\Support\RegistrationLaunchGate;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

it('requires STARTTLS and peer verification for the SMTP transport', function (): void {
    $config = config('mail.mailers.smtp');
    $config['host'] = 'smtp.gmail.com';
    $config['port'] = 587;
    $config['scheme'] = 'smtp';

    $transport = Mail::createSymfonyTransport($config);

    expect($transport)->toBeInstanceOf(EsmtpTransport::class)
        ->and($transport->isAutoTls())->toBeTrue()
        ->and($transport->isTlsRequired())->toBeTrue()
        ->and($config['verify_peer'])->toBeTrue();
});

it('uses the approved HTTPS host for generated reset links', function (): void {
    config(['app.url' => 'https://collectiva.plai.ac.id']);
    app()->detectEnvironment(fn (): string => 'production');
    (new AppServiceProvider(app()))->boot();
    URL::setRequest(Request::create('http://untrusted.example.test/forgot-password'));

    expect(route('password.reset', ['token' => 'synthetic-token']))
        ->toStartWith('https://collectiva.plai.ac.id/reset-password/synthetic-token');
});

it('renders branded HTML and text notifications without sending mail', function (): void {
    config(['app.url' => 'https://collectiva.plai.ac.id']);
    $message = (new MailMessage)
        ->greeting('Halo peserta,')
        ->line('Pendaftaranmu sedang ditinjau.')
        ->action('Lihat pendaftaran', 'https://collectiva.plai.ac.id/dashboard');
    $markdown = app(Markdown::class);

    $html = $markdown->render('notifications::email', $message->data())->toHtml();
    $text = $markdown->renderText('notifications::email', $message->data())->toHtml();

    expect($html)->toContain('PLAI COLLECTIVA', '/privacy-policy', '/terms-of-service', '#5b4b9a')
        ->and($text)->toContain('PLAI COLLECTIVA 2027', 'Kebijakan Privasi:', 'Ketentuan Layanan:');
});

it('keeps production account creation closed until Google SMTP is configured', function (): void {
    app()->detectEnvironment(fn (): string => 'production');
    $gate = app(RegistrationLaunchGate::class);

    expect($gate->accountCreationAllowed())->toBeFalse();

    config([
        'mail.default' => 'smtp',
        'mail.mailers.smtp.scheme' => 'smtp',
        'mail.mailers.smtp.host' => 'smtp.gmail.com',
        'mail.mailers.smtp.port' => 587,
        'mail.mailers.smtp.username' => 'sender@example.test',
        'mail.mailers.smtp.password' => 'synthetic-app-password',
        'mail.from.address' => 'sender@example.test',
    ]);

    expect($gate->accountCreationAllowed())->toBeTrue();

    config(['mail.mailers.smtp.require_tls' => false]);
    expect($gate->accountCreationAllowed())->toBeFalse();
});
