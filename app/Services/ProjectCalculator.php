<?php

namespace App\Services;

use App\Models\Project;

class ProjectCalculator
{
    public function __construct(
        protected CashflowCalculator $cashflowCalculator
    ) {}

    /**
     * Recalculate all dynamic fields for a project.
     * Semua angka profitability diturunkan dari Project Cashflow.
     */
    public function calculate(Project $project): void
    {
        $this->cashflowCalculator->calculate($project);
    }
}
