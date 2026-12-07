import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import './index.css'
import 'leaflet/dist/leaflet.css'
import App from './App.tsx'

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <App />
  </StrictMode>,
)

const SERVICE_WORKER_UPDATE_INTERVAL_MS = 5 * 60 * 1000

function checkForServiceWorkerUpdate() {
  if (!('serviceWorker' in navigator)) return

  navigator.serviceWorker
    .getRegistration('/driver-pwa/')
    .then((registration) => registration?.update())
    .catch(() => {})
}

window.addEventListener('load', checkForServiceWorkerUpdate)
window.addEventListener('focus', checkForServiceWorkerUpdate)
document.addEventListener('visibilitychange', () => {
  if (document.visibilityState === 'visible') {
    checkForServiceWorkerUpdate()
  }
})
window.setInterval(checkForServiceWorkerUpdate, SERVICE_WORKER_UPDATE_INTERVAL_MS)
