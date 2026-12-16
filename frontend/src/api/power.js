import client from './client'

export const getPlantPower = async ({ since }) => {
    const { data, night } = (await client.get('/power', { params: { since } })).data
    return { points: data, night }
}
