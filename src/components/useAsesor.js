import { useEffect, useState } from 'react';
import { asesorActual, estadoAsesor } from '../data/site';

// Asesor verificado del cliente (ver verificarAsesorDeUrl en data/site.js).
// listo: ya respondió el servidor; invalido: el QR traía un código que no es de un asesor activo.
export default function useAsesor() {
  const [info, setInfo] = useState({ listo: false, asesor: null, invalido: false });
  useEffect(() => {
    const leer = () => {
      const e = estadoAsesor();
      if (e.listo) setInfo({ listo: true, asesor: asesorActual(), invalido: e.codigoInvalido });
    };
    leer();
    addEventListener('asesor', leer);
    return () => removeEventListener('asesor', leer);
  }, []);
  return info;
}
