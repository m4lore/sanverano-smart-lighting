import client from './client'

export const getEnergyReport = async () => {
    const { data, tolerance_percent } = (await client.get('/energy-report')).data
    return { cabinets: data, tolerance: tolerance_percent }
}
