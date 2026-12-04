import type { ImgHTMLAttributes } from 'react';

type Props = Omit<ImgHTMLAttributes<HTMLImageElement>, 'src'> & {
    variant?: 'light' | 'dark' | 'theme';
};

export default function AppLogoIcon({
    alt = 'Lumen Studio',
    className = '',
    variant = 'theme',
    ...props
}: Props) {
    const logoClassName = `object-contain ${className}`;

    if (variant === 'light') {
        return (
            <img
                {...props}
                src="/lumen-studio-logo.webp"
                alt={alt}
                className={logoClassName}
            />
        );
    }

    if (variant === 'dark') {
        return (
            <img
                {...props}
                src="/lumen-studio-logo-dark-bg.webp"
                alt={alt}
                className={logoClassName}
            />
        );
    }

    return (
        <>
            <img
                {...props}
                src="/lumen-studio-logo.webp"
                alt={alt}
                className={`${logoClassName} dark:hidden`}
            />
            <img
                {...props}
                src="/lumen-studio-logo-dark-bg.webp"
                alt={alt}
                className={`${logoClassName} hidden dark:block`}
            />
        </>
    );
}
