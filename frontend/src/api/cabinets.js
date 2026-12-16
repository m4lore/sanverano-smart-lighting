import client from './client'

export const getCabinets = async () => (await client.get('/cabinets')).data.data

export const getPower = async ({ cabinetId, since }) =>
    (await client.get(`/cabinets/${cabinetId}/power`, { params: { since } })).data.data
