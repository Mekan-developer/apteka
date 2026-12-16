/** Without characters that are easy to confuse when read aloud or copied by hand: 0/O, 1/l/I. */
const ALPHABET = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

/** A random password to hand over to a new user. */
export function generatePassword(length = 12): string {
    // Bytes beyond the last whole alphabet are skipped, so every character is equally likely.
    const limit = 256 - (256 % ALPHABET.length);
    let password = '';

    while (password.length < length) {
        for (const byte of crypto.getRandomValues(new Uint8Array(length))) {
            if (byte < limit && password.length < length) {
                password += ALPHABET[byte % ALPHABET.length];
            }
        }
    }

    return password;
}
