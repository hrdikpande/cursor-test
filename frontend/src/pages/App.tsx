import { AppBar, Box, Button, Container, Toolbar, Typography } from '@mui/material'
import { Link as RouterLink } from 'react-router-dom'

export default function App() {
  return (
    <Box>
      <AppBar position="static">
        <Toolbar>
          <Typography variant="h6" sx={{ flexGrow: 1 }}>Enterprise RAG Chatbot</Typography>
          <Button color="inherit" component={RouterLink} to="/chat">Chat</Button>
          <Button color="inherit" component={RouterLink} to="/admin">Admin</Button>
          <Button color="inherit" component={RouterLink} to="/login">Login</Button>
        </Toolbar>
      </AppBar>
      <Container sx={{ py: 6 }}>
        <Typography variant="h4" gutterBottom>Welcome</Typography>
        <Typography>Use the navigation to chat or manage settings.</Typography>
      </Container>
    </Box>
  )
}

