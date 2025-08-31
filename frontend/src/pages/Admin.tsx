import { useEffect, useState } from 'react'
import { Box, Button, Container, Paper, Stack, TextField, Typography } from '@mui/material'
import axios from 'axios'

export default function Admin() {
  const [temperature, setTemperature] = useState(0.2)
  const [maxTokens, setMaxTokens] = useState(1024)
  const [systemPrompt, setSystemPrompt] = useState('You are a helpful assistant that only uses provided context.')
  const token = localStorage.getItem('token')

  const load = async () => {
    const res = await axios.get(import.meta.env.VITE_API_BASE + '/api/v1/admin/settings', {
      headers: token ? { Authorization: `Bearer ${token}` } : undefined
    })
    const d = res.data || {}
    if (d.temperature !== undefined) setTemperature(d.temperature)
    if (d.max_tokens !== undefined) setMaxTokens(d.max_tokens)
    if (d.system_prompt !== undefined) setSystemPrompt(d.system_prompt)
  }

  const save = async () => {
    await axios.put(import.meta.env.VITE_API_BASE + '/api/v1/admin/settings', {
      temperature,
      max_tokens: maxTokens,
      system_prompt: systemPrompt
    }, {
      headers: token ? { Authorization: `Bearer ${token}` } : undefined
    })
  }

  useEffect(() => { load() }, [])

  return (
    <Container sx={{ py: 6 }}>
      <Typography variant="h5" gutterBottom>Admin Settings</Typography>
      <Paper sx={{ p: 2 }}>
        <Stack spacing={2}>
          <TextField type="number" label="Temperature" value={temperature} onChange={e => setTemperature(parseFloat(e.target.value))} />
          <TextField type="number" label="Max Tokens" value={maxTokens} onChange={e => setMaxTokens(parseInt(e.target.value))} />
          <TextField multiline minRows={3} label="System Prompt" value={systemPrompt} onChange={e => setSystemPrompt(e.target.value)} />
          <Box>
            <Button variant="contained" onClick={save}>Save</Button>
          </Box>
        </Stack>
      </Paper>
    </Container>
  )
}

