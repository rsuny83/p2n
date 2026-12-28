import { useEffect } from 'react';

/** Bring the first question with an error into view. */
export function useShowFirstError(errors) {
    useEffect(() => {
        if (Object.keys(errors).length) {
            document.querySelector('[id$="-error"]')?.parentElement.scrollIntoView({ block: 'center', behavior: 'smooth' });
        }
    }, [errors]);
}
