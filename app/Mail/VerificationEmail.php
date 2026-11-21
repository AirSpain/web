<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class VerificationEmail extends Mailable


{
    public $userName;
    public $verificationUrl;

    public $lang;

    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct($userName, $verificationUrl, $lang)
    {
        $this->username = $userName;
        $this->verificationUrl = $verificationUrl;
        $this->lang = $lang;
    }


    private function getSubjectAndTtile() : string {
        $value = "Verification Email";
        switch($this->lang) {
            case "es":
                $value = "Email de verificación";
                break;
            case 'fr':
                $value = "E-mail de vérification";
                break;
            case "de":
                $value = "E-mail des Verifikations";
                break;
        }
        return $value;
    }
    /**
     * Get the message envelope.
     */
    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->getSubjectAndTtile(),
        );
    }

    /**
     * Get the message content definition.
     */
    public function content(): Content
    {
        return new Content(
            view: 'mail.verification',
            with: [
                'user' => $this->userName,
                'title' => $this->getSubjectAndTtile(),
                'year' => date('Y'),
                'app' => config('app.name'),
                'lang' => $this->lang,
            ]
        );
    }

    /**
     * Get the attachments for the message.
     *
     * @return array<int, Attachment>
     */
    public function attachments(): array
    {
        return [];
    }
}
