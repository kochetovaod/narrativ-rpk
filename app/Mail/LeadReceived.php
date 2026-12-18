<?php

namespace App\Mail;

use App\Models\Lead;
use Illuminate\Mail\Mailable;

class LeadReceived extends Mailable
{
    public function __construct(public Lead $lead) {}

    public function build(): self
    {
        return $this->subject('Новая заявка '.$this->lead->lead_number)->text('mail.lead');
    }
}
