/** Someone's age on a day, from a YYYY-MM-DD date of birth. Null while the date is not complete. */
export const ageOn = (today, dateOfBirth) => {
    if (!dateOfBirth) {
        return null;
    }

    const [year, month, day] = dateOfBirth.split('-').map(Number);
    const hadBirthday = today.getMonth() + 1 > month || (today.getMonth() + 1 === month && today.getDate() >= day);

    return today.getFullYear() - year - (hadBirthday ? 0 : 1);
};
