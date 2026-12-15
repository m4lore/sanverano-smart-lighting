import client from './client'

export const getDevice = async (id) => (await client.get(`/devices/${id}`)).data.data
