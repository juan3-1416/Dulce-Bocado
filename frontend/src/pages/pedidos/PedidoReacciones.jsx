import { useEffect, useState } from 'react';
import { listarReaccionesPedido } from '../../services/pedidoService';

const TITULOS = {
    CorreoObserver: 'Correo al cliente',
    InventarioObserver: 'Tarea para almacén',
    NotificacionObserver: 'Aviso interno',
};

const CLASES_ESTADO = {
    COMPLETADA: 'border-green-200 bg-green-50 text-green-900',
    FALLIDA: 'border-red-200 bg-red-50 text-red-900',
    OMITIDA: 'border-gray-200 bg-gray-50 text-gray-800',
    PENDIENTE: 'border-yellow-200 bg-yellow-50 text-yellow-900',
};

// Muestra lo que hizo cada observador cuando se confirmó el pedido.
export default function PedidoReacciones({ idPedido }) {
    const [reacciones, setReacciones] = useState([]);
    const [cargando, setCargando] = useState(true);
    const [error, setError] = useState('');

    useEffect(() => {
        let vigente = true;

        async function cargar() {
            try {
                setCargando(true);
                setError('');
                const data = await listarReaccionesPedido(idPedido);
                if (vigente) setReacciones(data.reacciones ?? []);
            } catch (err) {
                if (vigente) {
                    setReacciones([]);
                    setError(err.message || 'No se pudieron cargar los avisos.');
                }
            } finally {
                if (vigente) setCargando(false);
            }
        }

        void cargar();

        return () => {
            vigente = false;
        };
    }, [idPedido]);

    return (
        <section className="border-b border-theme-border-subtle pb-6">
            <h3 className="mb-4 text-base font-semibold text-theme-heading">
                Avisos y tareas de la confirmación
            </h3>

            {cargando && (
                <p className="text-sm text-theme-muted">Cargando avisos…</p>
            )}

            {!cargando && error && (
                <p role="alert" className="text-sm text-red-700">{error}</p>
            )}

            {!cargando && !error && reacciones.length === 0 && (
                <p className="text-sm text-theme-muted">
                    Este pedido no tiene avisos. Se generan al iniciar su preparación.
                </p>
            )}

            {!cargando && !error && reacciones.length > 0 && (
                <ul className="space-y-3">
                    {reacciones.map((reaccion) => (
                        <li
                            key={reaccion.observador}
                            className="rounded-lg border border-theme-border-subtle p-4"
                        >
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <p className="font-semibold text-theme-heading">
                                    {TITULOS[reaccion.observador] ?? reaccion.observador}
                                </p>
                                <span
                                    className={`rounded-full border px-2.5 py-1 text-xs font-semibold ${
                                        CLASES_ESTADO[reaccion.estado] ?? CLASES_ESTADO.PENDIENTE
                                    }`}
                                >
                                    {reaccion.estado}
                                </span>
                            </div>
                            <p className="mt-2 text-sm text-theme-body">{reaccion.mensaje}</p>
                            <p className="mt-1 text-xs text-theme-muted">{reaccion.observador}</p>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
