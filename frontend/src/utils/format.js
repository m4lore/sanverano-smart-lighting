export const kw = (w) =>
    (w / 1000).toLocaleString('it-IT', { minimumFractionDigits: 1, maximumFractionDigits: 1 })

export const hour = (t) =>
    new Date(t).toLocaleTimeString('it-IT', { hour: '2-digit', minute: '2-digit' })

export const count = (v) => Math.round(v).toLocaleString('it-IT', { useGrouping: 'always' })

export const percent = (v) =>
    `${v > 0 ? '+' : v < 0 ? '−' : ''}${Math.abs(v).toLocaleString('it-IT', { minimumFractionDigits: 1, maximumFractionDigits: 1 })}%`

export const day = (t) =>
    new Date(t).toLocaleDateString('it-IT', { day: '2-digit', month: '2-digit' })

export const since = (iso) => `dal ${day(iso)} alle ${hour(iso)}`

const shapes = { constant: 'Costante', step: 'A gradino', drift: 'In deriva' }

export const deviationLabel = (c) =>
    !c.out && c.shape === 'constant'
        ? null
        : `${shapes[c.shape]}, ${c.deviation > 0 ? 'sopra' : 'sotto'} l'atteso`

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
