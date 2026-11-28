<?php

namespace App\Mail;

use App\Models\MediaPurchaseRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PurchaseRequestUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public array $statusCopy;

    public string $title;

    public function __construct(
        public MediaPurchaseRequest $purchase,
        public string $portalUrl
    ) {
        $this->purchase->loadMissing(['member', 'mediaItem']);
        $this->title = $this->resolveTitle();
        $this->statusCopy = $this->copyFor((string) $this->purchase->status);
    }

    public function build()
    {
        return $this->subject($this->statusCopy['subject'])
            ->view('emails.purchases.updated');
    }

    private function resolveTitle(): string
    {
        $item = $this->purchase->mediaItem;
        if (!$item) {
            return 'Untitled';
        }

        $english = trim((string) $item->title_en);
        if ($english !== '') {
            return $english;
        }

        $arabic = trim((string) $item->title_ar);

        return $arabic !== '' ? $arabic : 'Untitled';
    }

    private function copyFor(string $status): array
    {
        $copies = [
            'approved' => [
                'subject' => 'Your purchase request has been approved — Alwattan Media Group',
                'preheader' => 'Your request to acquire a digital title has been approved.',
                'heading' => 'Your purchase request has been approved',
                'lead' => 'We are pleased to confirm that your request to acquire the title below has been approved. You may follow its progress from your member portal.',
                'label' => 'Approved',
            ],
            'rejected' => [
                'subject' => 'An update on your purchase request — Alwattan Media Group',
                'preheader' => 'Your purchase request could not be approved at this time.',
                'heading' => 'Your purchase request was not approved',
                'lead' => 'After review, we are unable to approve your request for the title below at this time. The note from our desk, where provided, is included for your reference.',
                'label' => 'Not approved',
            ],
            'in_review' => [
                'subject' => 'Your purchase request is under review — Alwattan Media Group',
                'preheader' => 'Your purchase request is now under editorial review.',
                'heading' => 'Your purchase request is under review',
                'lead' => 'Your request for the title below is now with our editorial team. We will write again when a decision has been reached.',
                'label' => 'Under review',
            ],
            'new' => [
                'subject' => 'Your purchase request has been updated — Alwattan Media Group',
                'preheader' => 'There is an update to your purchase request.',
                'heading' => 'Your purchase request has been updated',
                'lead' => 'The status of your request for the title below has been updated. The current position is recorded here.',
                'label' => 'Received',
            ],
        ];

        return $copies[$status] ?? $copies['new'];
    }
}
