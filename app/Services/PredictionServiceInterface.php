<?php

namespace App\Services;

interface PredictionServiceInterface
{
    public function calculate(int $iterations = 1000): array;
}
