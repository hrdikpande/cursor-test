import { useState } from 'react'
import { Box, Button, Container, TextField, Typography } from '@mui/material'
import axios from 'axios'

export default function Login() {
  const [username, setUsername] = useState('admin')
  const [password, setPassword] = useState('admin')
  const [message, setMessage] = useState('')

  const login = async () => {
    try {
      const res = await axios.post(import.meta.env.VITE_API_BASE + '/api/v1/auth/login', { username, password })
      localStorage.setItem('token', res.data.access_token)
      setMessage('Logged in')
    } catch (e: any) {
      setMessage(e?.response?.data?.detail || 'Login failed')
    }
  }

  return (
    <Container sx={{ py: 6 }}>
      <Typography variant="h5" gutterBottom>Login</Typography>
      <Box sx={{ display: 'grid', gap: 2, maxWidth: 360 }}>
        <TextField label="Username" value={username} onChange={e => setUsername(e.target.value)} />
        <TextField type="password" label="Password" value={password} onChange={e => setPassword(e.target.value)} />
        <Button variant="contained" onClick={login}>Login</Button>
        <Typography color="text.secondary">{message}</Typography>
      </Box>
    </Container>
  )
}

