<?php

declare(strict_types=1);

use Capell\AiSpendCaps\Tests\AiSpendCapsTestCase;

pest()->extend(AiSpendCapsTestCase::class)->group('ai-spend-caps')->in('.');
