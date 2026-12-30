<?php

namespace Tests;

use App\Models\ElectionSetting;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function openVotingSession(): void
    {
        ElectionSetting::current()->update([
            'voting_status' => ElectionSetting::VOTING_ACTIVE,
        ]);
    }
}
