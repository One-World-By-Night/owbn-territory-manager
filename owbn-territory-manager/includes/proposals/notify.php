<?php
defined('ABSPATH') || exit;

/**
 * Where "a change is waiting" mail goes: the setting, else the Membership office's own address from its coordinator record
 * (a position's mail goes to the position), else nobody.
 */
function owbn_tm_notify_address(): string {
    $set = trim((string) get_option('owbn_tm_notify_email', ''));
    if (is_email($set)) {
        return $set;
    }
    if (function_exists('owc_get_coordinator_detail')) {
        $detail = owc_get_coordinator_detail('membership');
        $found  = '';
        $walk = function ($node) use (&$walk, &$found) {
            if ($found !== '' || !is_array($node)) {
                return;
            }
            foreach ($node as $key => $value) {
                if ($key === 'display_email' && is_string($value) && is_email($value) && strtolower($value) !== 'web@owbn.net') {
                    $found = $value;
                    return;
                }
                if (is_array($value)) {
                    $walk($value);
                }
            }
        };
        if (!is_wp_error($detail)) {
            $walk((array) $detail);
        }
        if ($found !== '') {
            return $found;
        }
    }
    return '';
}

function owbn_tm_proposal_describe(array $p): string {
    switch ($p['kind']) {
        case 'edit':
            return sprintf(__('an edit to “%s”', 'owbn-territory-manager'), get_the_title($p['target']));
        case 'delete':
            return sprintf(__('removing “%s”', 'owbn-territory-manager'), get_the_title($p['target']));
        case 'add':
            return sprintf(__('adding “%s”', 'owbn-territory-manager'), (string) ($p['fields']['title'] ?? ''));
        default:
            return sprintf(__('an import of %s', 'owbn-territory-manager'), $p['import_name']);
    }
}

function owbn_tm_changes_url(string $tab = ''): string {
    return admin_url('admin.php?page=owbn-tm-changes' . ($tab !== '' ? '&tab=' . rawurlencode($tab) : ''));
}

function owbn_tm_proposal_notify_submitted(int $proposal_id): void {
    $to = owbn_tm_notify_address();
    $p  = owbn_tm_proposal_get($proposal_id);
    if ($to === '' || !$p) {
        return;
    }
    $lines = [
        sprintf(__('%1$s proposed %2$s.', 'owbn-territory-manager'), $p['by_name'], owbn_tm_proposal_describe($p)),
    ];
    if ($p['note'] !== '') {
        $lines[] = sprintf(__('Their note: %s', 'owbn-territory-manager'), $p['note']);
    }
    $lines[] = '';
    $lines[] = __('Review it, approve or reject it here:', 'owbn-territory-manager');
    $lines[] = owbn_tm_changes_url('pending');
    wp_mail($to, __('[OWbN] A territory change is waiting for approval', 'owbn-territory-manager'), implode("\n", $lines));
}

function owbn_tm_proposal_notify_decided(int $proposal_id): void {
    $p = owbn_tm_proposal_get($proposal_id);
    $user = $p ? get_userdata($p['by']) : false;
    if (!$p || !$user || !is_email($user->user_email)) {
        return;
    }
    $approved = $p['status'] === 'approved';
    $lines = [
        $approved
            ? sprintf(__('Your proposal, %1$s, was approved by %2$s and is now live.', 'owbn-territory-manager'), owbn_tm_proposal_describe($p), $p['decided_by'])
            : sprintf(__('Your proposal, %1$s, was not approved by %2$s.', 'owbn-territory-manager'), owbn_tm_proposal_describe($p), $p['decided_by']),
    ];
    if (!$approved && $p['decision_note'] !== '') {
        $lines[] = sprintf(__('Their note: %s', 'owbn-territory-manager'), $p['decision_note']);
    }
    $lines[] = '';
    $lines[] = owbn_tm_changes_url('mine');
    wp_mail($user->user_email, $approved ? __('[OWbN] Your territory change was approved', 'owbn-territory-manager') : __('[OWbN] Your territory change was not approved', 'owbn-territory-manager'), implode("\n", $lines));
}
