<?php

declare(strict_types=1);

namespace Tests\Unit\Forecasting;

use PHPUnit\Framework\TestCase;
use Phpml\Regression\LeastSquares;

/**
 * Guards the php-ml regression API the budget execution and PAC reports use
 * to project monthly figures.
 */
final class LeastSquaresRegressionTest extends TestCase
{
    public function testItProjectsALinearSeriesWithSingleFeatureSamples(): void
    {
        $model = new LeastSquares();
        $model->train([[1], [2], [3], [4]], [100.0, 200.0, 300.0, 400.0]);

        $this->assertEqualsWithDelta(1200.0, (float) $model->predict([[12]])[0], 0.001);
        $this->assertEqualsWithDelta(500.0, (float) $model->predict([5]), 0.001);
    }

    public function testItProjectsWithMultipleFeatures(): void
    {
        $model = new LeastSquares();
        $model->train([[1, 0], [2, 0], [3, 1], [4, 1], [5, 0]], [10.0, 20.0, 40.0, 50.0, 50.0]);

        $prediction = (float) $model->predict([[6, 1]])[0];

        $this->assertIsFloat($prediction);
        $this->assertEqualsWithDelta(70.0, $prediction, 0.001);
    }
}
