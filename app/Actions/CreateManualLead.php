<?php

declare(strict_types=1);

namespace App\Actions;

use App\Enums\LeadActivityType;
use App\Enums\RequestType;
use App\Models\Lead;
use App\Models\Project;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LeadRuleViolation;
use App\Services\LeadWorkflow;
use App\Support\Permissions;
use App\Support\Phone;

/**
 * A lead the team hears about outside the website forms: a Facebook message or comment, a WhatsApp chat, a phone call
 * or a referral. It is recorded with its channel so the CRM reports still show where leads come from. The person
 * must have contacted us (or agreed to be contacted); that is the only consent recorded here.
 */
class CreateManualLead
{
    /** channel => [source, medium, label] */
    public const CHANNELS = [
        'facebook_dm' => ['facebook', 'page_message', 'Facebook page message'],
        'facebook_comment' => ['facebook', 'page_comment', 'Facebook comment'],
        'facebook_lead_form' => ['facebook', 'lead_form', 'Facebook lead form (downloaded)'],
        'whatsapp' => ['whatsapp', 'chat', 'WhatsApp'],
        'phone' => ['phone', 'call', 'Phone call'],
        'referral' => ['referral', 'person', 'Referral'],
        'other' => ['other', 'manual', 'Other'],
    ];

    public function __construct(private readonly AuditLogger $audit, private readonly LeadWorkflow $workflow) {}

    /** @param array{name: string, phone: string, channel: string, project_id?: int|null, message?: string|null, campaign?: string|null} $data */
    public function __invoke(array $data, User $by): Lead
    {
        throw_unless($by->can(Permissions::LEADS_MANAGE), LeadRuleViolation::class, 'You are not allowed to add leads.');
        throw_unless(isset(self::CHANNELS[$data['channel'] ?? '']), LeadRuleViolation::class, 'Choose where the lead came from.');
        $name = trim($data['name']);
        throw_if($name === '', LeadRuleViolation::class, 'Enter the person’s name.');
        $phone = Phone::normalize($data['phone']);
        throw_if($phone === null, LeadRuleViolation::class, 'Enter a valid Bangladesh mobile number.');
        $project = ! empty($data['project_id']) ? Project::query()->find($data['project_id']) : null;
        [$source, $medium, $label] = self::CHANNELS[$data['channel']];
        $message = trim((string) ($data['message'] ?? '')) ?: null;

        // Same person already in the pipeline: add to that lead instead of creating a duplicate (docs/13 §3).
        $open = Lead::query()->where('phone', $phone)->openPipeline()->where('created_at', '>', now()->subDays(90))->latest('id')->first();
        if ($open) {
            return $this->workflow->appendInquiry($open, $project ? RequestType::ProjectInquiry : RequestType::Contact, $project?->name, $message ?? 'Contacted us on '.$label);
        }

        $lead = Lead::create([
            'name' => mb_substr($name, 0, 150), 'phone' => $phone, 'message' => $message,
            'request_type' => $project ? RequestType::ProjectInquiry : RequestType::Contact,
            'project_id' => $project?->id, 'developer_id' => $project?->developer_id,
            'utm_source' => $source, 'utm_medium' => $medium, 'utm_campaign' => filled($data['campaign'] ?? null) ? mb_substr(trim($data['campaign']), 0, 100) : null,
            'consent_given_at' => now(), 'consent_text_version' => 'manual-'.CreateLead::CONSENT_VERSION, 'marketing_consent' => false,
            'last_activity_at' => now(), 'meta' => ['entered_by' => $by->id, 'channel' => $data['channel']],
        ]);
        $this->workflow->logActivity($lead, LeadActivityType::Note, 'Added by '.$by->name.' from '.$label.($message ? ': '.mb_substr($message, 0, 300) : ''), $by);
        $this->audit->log('lead.added_manually', $lead, null, ['channel' => $data['channel']], $by->id);

        return $lead;
    }
}
