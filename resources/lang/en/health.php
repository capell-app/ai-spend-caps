<?php

declare(strict_types=1);

return [
    'enforcement' => [
        'label' => 'AI Spend Caps: limits are enforced',
        'passed' => 'Spend limits are registered with AI Orchestrator and the AI usage history is available.',
        'failed' => 'AI runs are not being checked against your spend limits, or the AI usage history is missing.',
        'remediation' => 'Install AI Orchestrator, run the database migrations, and make sure the AI Spend Caps service provider is loaded.',
    ],
];
