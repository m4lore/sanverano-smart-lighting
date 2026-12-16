import client from './client'

export const sendCommand = async ({ deviceId, action, value }) =>
    (await client.post(`/devices/${deviceId}/commands`, { action, value })).data.data

export const getCommands = async () => (await client.get('/commands')).data.data
