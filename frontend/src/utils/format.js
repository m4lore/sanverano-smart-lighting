export const kw = (w) =>
    (w / 1000).toLocaleString('it-IT', { minimumFractionDigits: 1, maximumFractionDigits: 1 })

export const hour = (t) =>
    new Date(t).toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' })

export const since = (iso) => {
    const day = new Date(iso).toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit' })
    return `dal ${day} alle ${hour(iso)}`
}

const alarms = {
    phase_loss: 'Mancanza fase',
    door_open: 'Porta aperta',
    overcurrent: 'Sovracorrente',
    overvoltage: 'Sovratensione',
    undervoltage: 'Sottotensione',
    overtemperature: 'Sovratemperatura',
    driver_fault: 'Guasto driver',
    low_power_factor: 'Fattore di potenza basso',
    manual_mode: 'Modalità manuale',
    breaker_tripped: 'Interruttore scattato',
}

export const alarmLabel = (code) => alarms[code] ?? code
