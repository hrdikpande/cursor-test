import { useState } from 'react'
import { Box, Button, Container, Paper, Stack, TextField, Typography } from '@mui/material'
import axios from 'axios'

export default function Chat() {
  const [question, setQuestion] = useState('What is this product?')
  const [answer, setAnswer] = useState('')
  const [sources, setSources] = useState<any[]>([])

  const ask = async () => {
    const token = localStorage.getItem('token')
    const res = await axios.post(import.meta.env.VITE_API_BASE + '/api/v1/chat', { question }, {
      headers: token ? { Authorization: `Bearer ${token}` } : undefined
    })
    setAnswer(res.data.answer)
    setSources(res.data.sources || [])
  }

  return (
    <Container sx={{ py: 6 }}>
      <Typography variant="h5" gutterBottom>Chat</Typography>
      <Stack spacing={2}>
        <TextField fullWidth label="Your question" value={question} onChange={e => setQuestion(e.target.value)} />
        <Button variant="contained" onClick={ask}>Ask</Button>
        {answer && (
          <Paper sx={{ p: 2 }}>
            <Typography variant="subtitle1">Answer</Typography>
            <Typography sx={{ whiteSpace: 'pre-wrap' }}>{answer}</Typography>
          </Paper>
        )}
        {sources.length > 0 && (
          <Paper sx={{ p: 2 }}>
            <Typography variant="subtitle1">Sources</Typography>
            {sources.map((s, i) => (
              <Box key={i} sx={{ mb: 1 }}>
                <Typography variant="caption" color="text.secondary">{JSON.stringify(s.metadata)}</Typography>
                <Typography sx={{ whiteSpace: 'pre-wrap' }}>{s.content}</Typography>
              </Box>
            ))}
          </Paper>
        )}
      </Stack>
    </Container>
  )
}

