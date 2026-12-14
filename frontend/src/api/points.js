import client from './client'

export const getPoints = async () => (await client.get('/points')).data.data
