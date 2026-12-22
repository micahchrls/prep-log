import type { SVGAttributes } from 'react';

/** Daily readings scattered around a steady trend line. */
export default function AppLogoIcon(props: SVGAttributes<SVGElement>) {
    return (
        <svg {...props} viewBox="0 0 40 40" xmlns="http://www.w3.org/2000/svg">
            <path
                d="M4 12.5 36 27.5"
                fill="none"
                stroke="currentColor"
                strokeWidth="4"
                strokeLinecap="round"
            />
            <circle cx="9" cy="24" r="3.5" />
            <circle cx="21" cy="10" r="3.5" />
            <circle cx="27" cy="33" r="3.5" />
        </svg>
    );
}
