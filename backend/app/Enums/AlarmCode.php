<?php

namespace App\Enums;

enum AlarmCode: string
{
    case PhaseLoss = 'phase_loss';
    case DoorOpen = 'door_open';
    case Overcurrent = 'overcurrent';
    case Overvoltage = 'overvoltage';
    case Undervoltage = 'undervoltage';
    case Overtemperature = 'overtemperature';
    case DriverFault = 'driver_fault';
    case LowPowerFactor = 'low_power_factor';
    case ManualMode = 'manual_mode';
    case BreakerTripped = 'breaker_tripped';
}
