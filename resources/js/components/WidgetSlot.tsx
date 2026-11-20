import React, { lazy, Suspense, useMemo } from 'react';
import { resolveModuleComponent } from '@/utils/ModuleResolver';

export default function WidgetSlot({ widgets = [], slotName = 'default' } :  {widgets: any[], slotName: string }) {
    const slotWidgets = useMemo(() => {
        return widgets
            .filter((widget) => widget.slot === slotName)
            .map((widget) => ({
                ...widget,
                LazyComponent: lazy(async () => {
                    const component = await resolveModuleComponent(widget.component);
                    // Fallback seguro por si el módulo se desactivó en caliente
                    return { default: component || (() => null) };
                }),
            }));
    }, [widgets, slotName]);

    if (!slotWidgets.length) {
        return null;
    }

    return (
        <div className="space-y-4">
            {slotWidgets.map((widget, index) => {
                const { LazyComponent, props, component } = widget;

                return (
                    <Suspense
                        key={`${component}-${index}`}
                        fallback={<div className="p-4 text-sm text-gray-400">Cargando módulo...</div>}
                    >
                        <LazyComponent {...props} />
                    </Suspense>
                );
            })}
        </div>
    );
}
