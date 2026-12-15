import { BrowserRouter, Navigate, Route, Routes } from 'react-router'
import Admin from './paginas/Admin.tsx'
import Encuesta from './paginas/Encuesta.tsx'

export default function App() {
  return (
    <BrowserRouter>
      <Routes>
        <Route path="/admin" element={<Admin />} />
        <Route path="/encuesta" element={<Encuesta />} />
        <Route path="*" element={<Navigate to="/encuesta" replace />} />
      </Routes>
    </BrowserRouter>
  )
}
