<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Application\DebtSimulationService;
use App\Domain\Debt\UnknownDebtTypeException;
use App\Domain\Provider\AllProvidersUnavailableException;
use App\Http\Requests\SimulateDebtsRequest;
use Illuminate\Http\JsonResponse;

final class VehicleDebtController
{
    public function __invoke(SimulateDebtsRequest $request, DebtSimulationService $service): JsonResponse
    {
        try {
            $result = $service->simulate($request->string('placa')->toString());

            return response()->json($result);
        } catch (UnknownDebtTypeException $exception) {
            return response()->json([
                'error' => 'unknown_debt_type',
                'type' => $exception->type,
            ], 422);
        } catch (AllProvidersUnavailableException) {
            return response()->json([
                'error' => 'all_providers_unavailable',
            ], 503);
        }
    }
}
