<?php

namespace App\DataAccess;

use App\Models\ScreeningTest;

/** Data Access Layer – ScreeningTestDA (P002, Table 4.10). Reads and writes `screening_tests`. */
class ScreeningTestDA
{
    /** INSERT the test and return the generated testID. */
    public function insertTest(ScreeningTest $test): int
    {
        $test->save();

        return (int) $test->testID;
    }

    public function findById(int $testID): ?ScreeningTest
    {
        return ScreeningTest::find($testID);
    }
}
