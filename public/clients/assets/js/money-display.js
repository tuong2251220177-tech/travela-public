window.formatCustomerMoney = function (amount) {
    return new Intl.NumberFormat('vi-VN', { maximumFractionDigits: 0 }).format(Number(amount)) + ' ₫';
};
