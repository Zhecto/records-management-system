<?php
const STATUS_LABELS = [
    'received'    => 'Received',
    'for_action'  => 'For action',
    'in_progress' => 'In progress',
    'completed'   => 'Completed',
    'archived'    => 'Archived',
];

// current status => statuses it may move to
const TRANSITIONS = [
    'received'    => ['for_action', 'completed'],
    'for_action'  => ['in_progress', 'completed'],
    'in_progress' => ['for_action', 'completed'],
    'completed'   => ['in_progress', 'archived'],
    'archived'    => [],
];

function statusLabel(string $s): string {
    return STATUS_LABELS[$s] ?? $s;
}