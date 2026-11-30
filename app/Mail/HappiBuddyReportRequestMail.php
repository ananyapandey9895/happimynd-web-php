<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class HappiBuddyReportRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public $psychologist;
    public $userName;
    public $adminName;
    public $reportRequest;

    public function __construct($psychologist, $userName, $adminName, $reportRequest)
    {
        $this->psychologist = $psychologist;
        $this->userName = $userName;
        $this->adminName = $adminName;
        $this->reportRequest = $reportRequest;
    }

    public function build()
    {
        return $this->subject('Please submit the HappiBUDDY monthly report for ' . $this->userName)
                    ->from(env('MAIL_FROM_ADDRESS'))
                    ->view('emails.happi_buddy_report_request');
    }
}
