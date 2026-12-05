<?php

require_once __DIR__ . '/../classes/EnquiryClass.php';
require_once __DIR__ . '/../core/email_layout.php';

/*
 * Customer enquiries: saved from the Contact page (and emailed to the shop's
 * inbox as a heads-up), then answered from Admin > Enquiries. The reply is
 * emailed to the customer and kept with the message.
 */
class EnquiryController
{
    private $enquiries;

    public function __construct()
    {
        $this->enquiries = new EnquiryClass();
    }

    /** Saves a message from the Contact page. Returns the new ID, or 0. */
    public function receive($customerId, $name, $email, $phone, $subject, $message)
    {
        $id = $this->enquiries->add($customerId > 0 ? (int) $customerId : null, $name, $email, $phone !== '' ? $phone : null, $subject, $message);
        if (!$id) {
            return 0;
        }

        // A heads-up to the shop's inbox; the message itself is safe in the admin either way.
        hm_email_send(hm_store_inbox(), HM_SITE_NAME, 'New enquiry: ' . $subject . ' (from ' . $name . ')', [
            'label' => 'New enquiry',
            'title' => $subject,
            'intro' => $message,
            'details' => array_filter([
                'From' => $name,
                'Email' => $email,
                'Phone' => $phone,
                'Sent' => date('j F Y, g:i a'),
            ]),
            'button' => ['Answer in the admin', absolute_url(BASE_URL . 'views/admin/enquiries.php?open=' . $id)],
        ], $email);

        return $id;
    }

    public function get($messageId)
    {
        return $this->enquiries->get((int) $messageId);
    }

    public function getAll($status = '')
    {
        return $this->enquiries->getAll(in_array($status, ['new', 'replied', 'closed'], true) ? $status : '');
    }

    public function countByStatus()
    {
        return $this->enquiries->countByStatus();
    }

    /** Emails the answer to the customer and keeps it with the message. Returns true or an error. */
    public function reply(array $enquiry, $text)
    {
        $text = trim(strip_tags((string) $text));
        if (mb_strlen($text) < 2) {
            return 'Write your reply first.';
        }
        if (mb_strlen($text) > 5000) {
            return 'Replies can be up to 5,000 characters.';
        }

        $firstName = strtok(trim($enquiry['sender_name']), ' ') ?: 'there';
        $sent = hm_email_send($enquiry['sender_email'], $enquiry['sender_name'], 'Re: ' . $enquiry['subject'] . ' (' . HM_SITE_NAME . ')', [
            'label' => 'Reply to your message',
            'title' => 'Hello ' . $firstName,
            'intro' => $text,
            'notes' => [
                'You wrote on ' . date('j F Y', strtotime($enquiry['created_at'])) . ':',
                mb_strimwidth($enquiry['message'], 0, 600, '...'),
                'Reply to this email if you have any other questions.',
            ],
        ]);

        if (!$sent) {
            return 'The reply could not be emailed. Check the email settings, then try again.';
        }

        return $this->enquiries->saveReply((int) $enquiry['message_id'], $text) ? true : 'The reply was emailed but could not be saved.';
    }

    public function close($messageId)
    {
        return $this->enquiries->setStatus((int) $messageId, 'closed');
    }

    public function reopen($messageId)
    {
        return $this->enquiries->setStatus((int) $messageId, 'new');
    }

    public function delete($messageId)
    {
        return $this->enquiries->delete((int) $messageId);
    }
}
