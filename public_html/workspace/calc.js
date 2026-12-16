/* The draft's contribution estimates, applied to saved wage records. */
function pcalc(g, statutory) {
    const z = statutory ? 1 : 0;
    const capped = Math.min(g, PAY.ceil);
    const ee = { epf: z * cr(g * PAY.epfEe), soc: z * r2(capped * PAY.socEe), eis: z * r2(capped * PAY.eis) };
    const er = { epf: z * cr(g * epfEr(g)), soc: z * r2(capped * PAY.socEr), eis: z * r2(capped * PAY.eis) };
    const sum = values => Object.values(values).reduce((a, b) => a + b, 0);
    return { g, ee, er, eeT: r2(sum(ee)), erT: r2(sum(er)), net: r2(g - sum(ee)), cost: r2(g + sum(er)) };
}

const activeStaff = month => S.staff.filter(e => e[6] <= monthEnd(month) && (!e[7] || e[7] >= month + '-01'));
const daysFor = (staff, month) => S.days.filter(day => day[4] === staff[5] && day[0].startsWith(month));

function ptotals(month) {
    const rows = activeStaff(month).map(staff => ({
        staff, count: daysFor(staff, month).length,
        ...pcalc(staff[3] === 'M' ? staff[2] : daysFor(staff, month).reduce((sum, day) => sum + day[2], 0), staff[4])
    }));
    const sum = fn => r2(rows.reduce((total, row) => total + fn(row), 0));
    return {
        rows, gross: sum(row => row.g), employer: sum(row => row.erT), cost: sum(row => row.cost),
        employee: sum(row => row.eeT), sum
    };
}
