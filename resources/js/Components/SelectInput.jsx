import { enhanceSelect } from '@/select';
import { useEffect, useRef } from 'react';

export default function SelectInput({ icon: Icon, value, onChange, children, ...props }) {
    const select = useRef(null);
    const picker = useRef(null);
    const handleChange = useRef(onChange);

    useEffect(() => {
        handleChange.current = onChange;
    });

    useEffect(() => {
        picker.current = enhanceSelect(select.current, {
            onChange: (selected) => handleChange.current(selected),
        });

        return () => picker.current.destroy();
    }, []);

    useEffect(() => {
        if (picker.current.getValue() !== String(value)) {
            picker.current.setValue(value, true);
        }
    }, [value]);

    return (
        <div className="control">
            {Icon && <Icon className="control-icon" aria-hidden="true" />}
            <select {...props} ref={select} defaultValue={value} className="control-input">
                {children}
            </select>
        </div>
    );
}
