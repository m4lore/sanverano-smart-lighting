import client from './client'

export const getCabinets = async () => (await client.get('/cabinets')).data.data
