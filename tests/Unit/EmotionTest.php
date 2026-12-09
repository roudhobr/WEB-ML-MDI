<?php

namespace Tests\Unit;

use App\Support\Emotion;
use Tests\TestCase;

class EmotionTest extends TestCase
{
    public function test_all_seven_classes_have_metadata(): void
    {
        $this->assertCount(7, Emotion::classes());

        foreach (Emotion::classes() as $class) {
            $this->assertNotEmpty(Emotion::label($class));
            $this->assertNotEmpty(Emotion::emoji($class));
            $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/i', Emotion::color($class));
        }
    }
}
