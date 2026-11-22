<?php

declare(strict_types=1);

return [
    'enforcement' => [
        'label' => 'AI Spend Caps: Limits werden durchgesetzt',
        'passed' => 'Ausgabenlimits sind bei AI Orchestrator registriert, und der Verlauf der KI-Nutzung ist verfügbar.',
        'failed' => 'KI-Ausführungen werden nicht anhand Ihrer Ausgabenlimits geprüft, oder der Verlauf der KI-Nutzung fehlt.',
        'remediation' => 'Installieren Sie AI Orchestrator, führen Sie die Datenbankmigrationen aus und stellen Sie sicher, dass der AI Spend Caps Service Provider geladen ist.',
    ],
];
