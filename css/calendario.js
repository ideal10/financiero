// JavaScript Document
// ************** ESTE ES EL CALENDARIO **********
var fc_ie = false;
if (document.all) { fc_ie = true; }

var calendars = Array();
var fc_months = Array('Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic');
var fc_openCal;
var fc_calCount = 0;

/**
 * Folder this script is served from (css/), so the calendar finds its stylesheet and the
 * logo from any URL, including the routed screens of the new interface.
 */
var fc_baseUrl = document.currentScript && document.currentScript.src
	? document.currentScript.src.replace(/[^\/]*$/, '')
	: 'css/';

/**
 * Loads the calendar's own stylesheet (css/calendario.css) once, next to this script,
 * so every page that includes the calendar gets its look whatever css2*.css it uses.
 */
(function fc_loadStylesheet() {
	if (document.getElementById('fc-stylesheet')) { return; }
	var link = document.createElement('link');
	link.id = 'fc-stylesheet';
	link.rel = 'stylesheet';
	link.type = 'text/css';
	link.href = fc_baseUrl + 'calendario.css?v=20261213';
	(document.head || document.getElementsByTagName('head')[0]).appendChild(link);
})();

/**
 * Closes the open calendar when the user clicks anywhere outside it. A click on the
 * field that opened it is left alone, so its double click still toggles the calendar.
 */
document.addEventListener('mousedown', function fc_closeOnOutsideClick(event) {
	var cal = fc_openCal;
	if (typeof(cal) == 'undefined' || !cal.shown || !cal.div) { return; }
	if (cal.div.contains(event.target)) { return; }
	if (cal.element && cal.element.contains(event.target)) { return; }
	cal.hide();
}, true);

/**
 * Date fields (<input type="date">) inside an element marked data-calendario, as the whole
 * new interface is (#myapp in Vistas/Templates/headerAdmin.php), show their date as
 * dd/mm/aaaa (see fc_convertDateField below) and their calendar icon opens this calendar.
 * A field marked data-calendario="no" keeps the browser's field and calendar; the calendar
 * of disabled and read-only fields does not open.
 */
var fc_iconWidth = 32;
document.addEventListener('click', function fc_openForDateFields(event) {
	var field = event.target;
	if (!field.matches || !field.matches(fc_dateFieldSelector) || field.disabled || field.readOnly) { return; }
	var marked = field.closest('[data-calendario]');
	if (!marked || marked.getAttribute('data-calendario') == 'no') { return; }
	if (event.clientX < field.getBoundingClientRect().right - fc_iconWidth) { return; }
	event.preventDefault();
	displayCalendar(field);
}, true);

/**
 * The browser draws <input type="date"> in its own language, so an English browser shows
 * month/day/year. Each date field marked as above becomes a text field (data-fc-date) that
 * shows and takes the date as day/month/year (dd/mm/aaaa) but still reads and writes its
 * value property as YYYY-MM-DD, as the date field did: v-model, :value and the scripts
 * that read .value keep working unchanged. Its calendar icon is drawn by calendario.css.
 * Fields are converted when they enter the page, including those Vue renders later.
 */
var fc_dateFieldSelector = 'input[type="date"], input[data-fc-date]';
var fc_valueProperty = Object.getOwnPropertyDescriptor(HTMLInputElement.prototype, 'value');

function fc_isValidDate(year, month, day) {
	return year >= 1 && month >= 1 && month <= 12 && day >= 1 && day <= new Date(year, month, 0).getDate();
}

/** "2026-12-13" as "13/12/2026"; anything that is not a valid YYYY-MM-DD date as "", as a date field drops it. */
function fc_isoToDayFirst(value) {
	var match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value == null ? '' : String(value));
	if (!match || !fc_isValidDate(+match[1], +match[2], +match[3])) { return ''; }
	return match[3] + '/' + match[2] + '/' + match[1];
}

/** "13/12/2026" as "2026-12-13"; an incomplete or invalid date as "", as a date field reports it. */
function fc_dayFirstToIso(text) {
	var match = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(text);
	if (!match || !fc_isValidDate(+match[3], +match[2], +match[1])) { return ''; }
	return match[3] + '-' + match[2] + '-' + match[1];
}

/**
 * Formats what was typed as dd/mm/aaaa: digits only, a slash before the month and the year
 * once their digits start. A slash typed after a single digit of the day or the month pads
 * it ("1/" is "01"), and a pasted YYYY-MM-DD date is turned around.
 */
function fc_maskDayFirst(text) {
	if (/^\s*\d{4}-\d{2}-\d{2}\s*$/.test(text)) { return fc_isoToDayFirst(text.trim()); }
	var parts = text.replace(/[^\d\/]/g, '').split('/');
	var digits = '';
	for (var i = 0; i < parts.length; i++) {
		var closed = i < parts.length - 1;
		digits += closed && i < 2 && digits.length == i * 2 && parts[i].length == 1 ? '0' + parts[i] : parts[i];
	}
	digits = digits.substring(0, 8);
	var out = digits.substring(0, 2);
	if (digits.length > 2) { out += '/' + digits.substring(2, 4); }
	if (digits.length > 4) { out += '/' + digits.substring(4); }
	return out;
}

/** The position in a masked text right after its count-th digit. */
function fc_positionAfterDigits(text, count) {
	if (count <= 0) { return 0; }
	for (var i = 0, seen = 0; i < text.length; i++) {
		if (/\d/.test(text.charAt(i)) && ++seen == count) { return i + 1; }
	}
	return text.length;
}

function fc_convertDateField(field) {
	if (field.fc_dayFirst) { return; }
	var marked = field.closest('[data-calendario]');
	if (!marked || marked.getAttribute('data-calendario') == 'no') { return; }
	var value = fc_valueProperty.get.call(field);
	field.fc_dayFirst = true;
	field.setAttribute('data-fc-date', '');
	field.type = 'text';
	field.maxLength = 10;
	field.inputMode = 'numeric';
	field.autocomplete = 'off';
	if (!field.hasAttribute('placeholder')) { field.placeholder = 'dd/mm/aaaa'; }
	Object.defineProperty(field, 'value', {
		configurable: true,
		get: function () { return fc_dayFirstToIso(fc_valueProperty.get.call(this)); },
		set: function (iso) { fc_valueProperty.set.call(this, fc_isoToDayFirst(iso)); }
	});
	field.value = value;
}

function fc_convertDateFieldsIn(node) {
	if (node.nodeType != 1) { return; }
	if (node.matches(fc_dateFieldSelector)) { fc_convertDateField(node); }
	var fields = node.querySelectorAll(fc_dateFieldSelector);
	for (var i = 0; i < fields.length; i++) { fc_convertDateField(fields[i]); }
}

new MutationObserver(function fc_convertAddedDateFields(records) {
	for (var i = 0; i < records.length; i++) {
		for (var j = 0; j < records[i].addedNodes.length; j++) { fc_convertDateFieldsIn(records[i].addedNodes[j]); }
	}
}).observe(document.documentElement, { childList: true, subtree: true });

if (document.readyState == 'loading') {
	document.addEventListener('DOMContentLoaded', function () { fc_convertDateFieldsIn(document.body); });
} else {
	fc_convertDateFieldsIn(document.body);
}

/**
 * Masks a converted field as the user types, in the capture phase so v-model reads the
 * masked text. The caret stays after the same digit, or at the end if it was there.
 */
document.addEventListener('input', function fc_maskDateFields(event) {
	var field = event.target;
	if (!field.fc_dayFirst) { return; }
	var text = fc_valueProperty.get.call(field);
	var masked = fc_maskDayFirst(text);
	if (masked == text) { return; }
	var caret = field.selectionStart;
	var position = caret >= text.length
		? masked.length
		: fc_positionAfterDigits(masked, text.substring(0, caret).replace(/\D/g, '').length);
	fc_valueProperty.set.call(field, masked);
	field.setSelectionRange(position, position);
}, true);

function getCalendar(fieldId)
{
	return calendars[fieldId];
}

function displayCalendarFor(fieldId)
{
	var formElement = fc_getObj(fieldId);
	displayCalendar(formElement);
}

function displayCalendar(formElement)
{
	if (!formElement.id){formElement.id = fc_calCount++;}
	var cal = calendars[formElement.id];
	if (typeof(cal) == 'undefined')
	{
		cal = new floobleCalendar();
		cal.setElement(formElement);
		calendars[formElement.id] = cal;
	}
	if (cal.shown){cal.hide();}
	else {cal.show();}
}

function display3FieldCalendar(me, de, ye)
{
	if (!me.id) { me.id = fc_calCount++; }
	if (!de.id) { de.id = fc_calCount++; }
	if (!ye.id) { ye.id = fc_calCount++; }
	var id = me.id + '-' + de.id + '-' + ye.id;
	var cal = calendars[id];
	if (typeof(cal) == 'undefined')
	{
		cal = new floobleCalendar();
		cal.setElements(me, de, ye);
		calendars[id] = cal;
	}
	if (cal.shown){cal.hide();}
	else {cal.show();}
}
//--Class Stuff--------------------------------------------------
function floobleCalendar()
{
	// Define Methods
	this.setElement = fc_setElement;
	this.setElements = fc_setElements;
	this.parseDate = fc_parseDate;
	this.generateHTML = fc_generateHTML;
	this.show = fc_show;
	this.hide = fc_hide;
	this.moveMonth = fc_moveMonth;
	this.setDate = fc_setDate;
	this.formatDate = fc_formatDate;
	this.setDateFields = fc_setDateFields;
	this.parseDateFields = fc_parseDateFields;
	this.selMonth = opcion_sel_mes;
	this.selYear = opcion_sel_anio;
	this.shown = false;
}

function fc_setElement(formElement)
{
	this.element = formElement;
	this.format = this.element.type == 'date' || this.element.fc_dayFirst ? 'YYYY-MM-DD' : this.element.title;
	this.value = this.element.value;
	this.id = this.element.id;
	this.mode = 1;
}

function fc_setElements(monthElement, dayElement, yearElement)
{
	this.mElement = monthElement;
	this.dElement = dayElement;
	this.yElement = yearElement;
	this.id = this.mElement.id + '-' + this.dElement.id + '-' + this.yElement.id;
	this.element = this.mElement;
	if (fc_absoluteOffsetLeft(this.dElement) < fc_absoluteOffsetLeft(this.element))
	{
		this.element = this.dElement;
	}
	if (fc_absoluteOffsetLeft(this.yElement) < fc_absoluteOffsetLeft(this.element))
	{
		this.element = this.yElement;
	}
	if (fc_absoluteOffsetTop(this.mElement) > fc_absoluteOffsetTop(this.element))
	{
		this.element = this.mElement;
	}
	if (fc_absoluteOffsetTop(this.dElement) > fc_absoluteOffsetTop(this.element))
	{
		this.element = this.dElement;
	}
	if (fc_absoluteOffsetTop(this.yElement) > fc_absoluteOffsetTop(this.element))
	{
		this.element = this.yElement;
	}
	this.mode = 2;
}

/**
 * Reads the field's date with its format. The year, month and day are read first and the
 * date is built at the end, so a day of today's month never pushes the month over.
 */
function fc_parseDate()
{
	if (this.element.value) 
	{
		var today = new Date();
		var parts = { year: today.getFullYear(), month: today.getMonth(), day: today.getDate() };
		var out = '';
		var token = '';
		var lastCh, ch;
		var start = 0;
		lastCh = this.format.substring(0, 1);
		for (i = 0; i < this.format.length; i++)
		{
			ch = this.format.substring(i, i+1);
			if (ch == lastCh) { token += ch;}
			else
			{
				fc_parseToken(parts, token, this.element.value, start);
				start += token.length;
				token = ch;
			}
			lastCh = ch;
		}
		fc_parseToken(parts, token, this.element.value, start);
		this.date = fc_buildDate(parts.year, parts.month, parts.day);
	}
	else {this.date = new Date();}
	if ('' + this.date.getMonth() == 'NaN') 
	{
		this.date = new Date();
	}
}

function fc_parseDateFields()
{
	var today = new Date();
	this.date = fc_buildDate(
		this.yElement.value ? parseInt(fc_getFieldValue(this.yElement), 10) : today.getFullYear(),
		this.mElement.value ? parseInt(fc_getFieldValue(this.mElement), 10) - 1 : today.getMonth(),
		this.dElement.value ? parseInt(fc_getFieldValue(this.dElement), 10) : today.getDate()
	);
	if ('' + this.date.getMonth() == 'NaN') {this.date = new Date();}
}
/**
 * @param {*} d 
 * @param {*} m 
 * @param {*} y  envio de datos a input
 */

function fc_setDate(d, m, y) 
{
	this.date = new Date(y, m, d);
	if (this.mode == 1) 
	{
		this.element.value = this.formatDate();
		fc_notifyChange(this.element);
	}
	else
	{
		this.setDateFields();
	}
	this.hide();
}

/**
 * Tells the page the field changed, as a user edit would: an input event, which Vue's
 * v-model listens to, then a change event, which runs the field's onchange attribute
 * (legacy pages such as ccp-cdpbasico.php use it to set the fiscal year).
 */
function fc_notifyChange(field)
{
	field.dispatchEvent(new Event('input', { bubbles: true }));
	field.dispatchEvent(new Event('change', { bubbles: true }));
}

function fc_setDateFields()
{
	fc_setFieldValue(this.mElement, fc_zeroPad(this.date.getMonth() + 1));
	fc_setFieldValue(this.dElement, fc_zeroPad(this.date.getDate()));
	fc_setFieldValue(this.yElement, this.date.getFullYear());
}

function fc_formatDate()
{
	var out = '';
	var token = '';
	var lastCh, ch;
	lastCh = this.format.substring(0, 1);
	for (i = 0; i < this.format.length; i++) {
		ch = this.format.substring(i, i+1);
		if (ch == lastCh) { 
			token += ch;
		} else {
			out += fc_formatToken(this.date, token);
			token = ch;
		}
		lastCh = ch;
	}
	out += fc_formatToken(this.date, token);
	return out;
}

function fc_show()
{
	if (typeof(fc_openCal) != 'undefined') { fc_openCal.hide(); }

	if (this.mode == 1){this.parseDate();}
	else {this.parseDateFields();}
	this.showDate = new Date(this.date.getFullYear(), this.date.getMonth(), 1);
	if (typeof(this.div) != 'undefined') {this.div.innerHTML = this.generateHTML();}

	if (typeof(this.div) == 'undefined') 
	{
		this.div = document.createElement('DIV');
		this.div.style.position = 'absolute';
		this.div.style.display = 'none';
		this.div.className = 'fc_main';
		this.div.innerHTML = this.generateHTML();
		document.body.appendChild(this.div);
	}
	// Under the field, aligned to its left edge; shifted left (or above the field) when
	// that would leave the window, as for date fields at the right end of a filter bar.
	var rect = this.element.getBoundingClientRect();
	this.div.style.visibility = 'hidden';
	this.div.style.display = 'block';
	var width = this.div.offsetWidth;
	var height = this.div.offsetHeight;
	var viewportWidth = document.documentElement.clientWidth;
	var viewportHeight = document.documentElement.clientHeight;
	var left = rect.left;
	if (left + width > viewportWidth) { left = Math.max(0, Math.min(rect.right, viewportWidth) - width); }
	var top = rect.bottom + 1;
	if (top + height > viewportHeight && rect.top - height - 1 >= 0) { top = rect.top - height - 1; }
	this.div.style.left = (left + window.pageXOffset) + 'px';
	this.div.style.top = (top + window.pageYOffset) + 'px';
	this.div.style.visibility = '';
	this.shown = true;
	fc_openCal = this;
}

/**
 * Builds the calendar markup: header with close button, the year/month navigation row
 * (<< < [month][year] > >>), the weekday names and the days of the month shown.
 * The lists pass themselves (this) and not their id as a variable: with a hyphen in the
 * field's id that is a subtraction, which fails and leaves the days of the previous month.
 */
function fc_generateHTML()
{
	var my;
	var actual = new Date();
	var call = 'getCalendar(\'' + this.id + '\')';
	var shownYear = fc_getYear(this.showDate);
	var html = '<TABLE class="fc_table"><TR><TD CLASS="fc_head" COLSPAN="4"><i class="fa fa-calendar"></i> Calendario</TD><td colspan="2" class="fc_logo"><img src="' + fc_baseUrl + '../imagenes/ideal10_nombre.svg" alt="IDEAL10"></td><TD CLASS="fc_close" title="Cerrar" onClick="' + call + '.hide();">&times;</TD></TR>';
	html += '<TR class="fc_navrow"><TD CLASS="fc_nav" title="Año anterior" onClick="' + call + '.moveMonth(-12);">&laquo;</TD><TD CLASS="fc_nav" title="Mes anterior" onClick="' + call + '.moveMonth(-1);">&lsaquo;</TD>';
	html += '<TD COLSPAN="3" CLASS="fc_selects"><select id="cal_months' + this.id + '" class="sl_date" onchange="' + call + '.selMonth(this)">';
	for (my = 0; my < fc_months.length; my++) {
		html += '<option value="' + my + '"' + (my == this.showDate.getMonth() ? ' selected="selected"' : '') + '>' + fc_months[my] + '</option>';
	}
	html += '</select><select id="cal_years' + this.id + '" class="sl_date" onchange="' + call + '.selYear(this)">';
	var lastYear = actual.getFullYear() + 10;
	if (shownYear > lastYear || shownYear <= 1940) {
		html += '<option value="' + shownYear + '" selected="selected">' + shownYear + '</option>';
	}
	for (my = lastYear; my > 1940; my--) {
		html += '<option value="' + my + '"' + (my == shownYear ? ' selected="selected"' : '') + '>' + my + '</option>';
	}
	html += '</select></TD><TD CLASS="fc_nav" title="Mes siguiente" onClick="' + call + '.moveMonth(1);">&rsaquo;</TD><TD CLASS="fc_nav" title="Año siguiente" onClick="' + call + '.moveMonth(12);">&raquo;</TD></TR>';
	html += '<TR><TD CLASS="fc_wk">Lu</TD><TD CLASS="fc_wk">Ma</TD><TD CLASS="fc_wk">Mi</TD><TD CLASS="fc_wk">Ju</TD><TD CLASS="fc_wk">Vi</TD><TD class="fc_wknd">Sa</TD><TD class="fc_wknd">Do</TD></TR>';
	html += '<TR>';
	var dow = 0;
	var i, classes;
	var totald = fc_monthLength(this.showDate);
	var mes = this.showDate.getMonth();
	var isSelectedMonth = mes == this.date.getMonth() && shownYear == fc_getYear(this.date);
	var isCurrentMonth = mes == actual.getMonth() && shownYear == actual.getFullYear();
	for (i = 0; i < fc_firstDOW(this.showDate); i++) {
		dow++;
		html += '<TD class="fc_empty"></TD>';
	}
	for (i = 1; i <= totald; i++) {
		if (dow == 0) { html += '<TR>'; }
		classes = 'fc_date';
		if (isSelectedMonth && this.date.getDate() == i) { classes += ' fc_selected'; }
		if (isCurrentMonth && actual.getDate() == i) { classes += ' fc_today'; }
		html += '<TD CLASS="' + classes + '" onClick="' + call + '.setDate(' + i + ', ' + mes + ', ' + shownYear + ');">' + i + '</TD>';
		dow++;
		if (dow == 7) {
			html += '</TR>';
			dow = 0;
		}
	}
	if (dow != 0) {
		for (i = dow; i < 7; i++) {
			html += '<TD class="fc_empty"></TD>';
		}
	}
	html +='</TR>';
	html += '</TABLE>';
	return html;
}

function fc_hide() {
    if (this.div != false) {
        this.div.style.display = 'none';
    }
    this.shown = false;
    fc_openCal = undefined;
}

function opcion_sel_mes(dato) {
    var mes=dato.value;
    this.showDate.setMonth(mes);
    this.div.innerHTML = this.generateHTML();
}

function opcion_sel_anio(dato) {
    var anio=dato.value;
    this.showDate.setYear(anio);
    this.div.innerHTML = this.generateHTML();
}
/**
 * Funcion para cambiar de mes a mes 
 * y año a a año
 * 
 */
function fc_moveMonth(amount) {
    var m = this.showDate.getMonth();
    var y = fc_getYear(this.showDate);
    if (amount == 1) {
        if (m == 0
            || m == 2
            || m == 4
            || m == 6
            || m == 7
            || m == 9
            || m == 11) {
            this.showDate.setMonth(m + 1);
        }
        if (m == 11) {
            this.showDate.setMonth(0);
            this.showDate.setYear(y + 1);
        } else {
            this.showDate.setMonth(m + 1);
        }
    } else if (amount == -1)  {
        if (m == 0)  {
            this.showDate.setMonth(11);
            this.showDate.setYear(y - 1);
        } else {
            this.showDate.setMonth(m - 1);
        }
    } else if (amount == 12) {
        this.showDate.setYear(y + 1);
    } else if (amount == -12) {
        this.showDate.setYear(y - 1);
    }
    this.div.innerHTML = this.generateHTML();
}

//--Utils-------------------------------------------------------------
function fc_absoluteOffsetTop(obj) {
    var top = obj.offsetTop;
    var parent = obj.offsetParent;
    while (parent != document.body) {
        top += parent.offsetTop;
        parent = parent.offsetParent;
    }
    return top;
 }

 function fc_absoluteOffsetLeft(obj) {
    var left = obj.offsetLeft;
    var parent = obj.offsetParent;
    while (parent != document.body) {
        left += parent.offsetLeft;
        parent = parent.offsetParent;
    }
    return left;
 }

 function fc_firstDOW(date) {
    var dow = date.getDay();
    var day = date.getDate();
    if (day % 7 == 0) return dow;
    return (7 + dow - (day % 7)) % 7; 
 }

 function fc_getYear(date) {
    var y = date.getYear();
    if (y > 1900) return y;
    return 1900 + y;
 }

 /**
  * Dias del segun el mes
  * 
  */

 function fc_monthLength(date) {
    var month = date.getMonth();
    var totald = 30;
     if (month == 0
         || month == 2
         || month == 4
         || month == 6
         || month == 7
         || month == 9
         || month == 11) { totald = 31; }
    if (month == 1) {
        var year = date.getYear();
        if (year % 4 == 0 && (year % 400 == 0 || year % 100 != 0)) {
            totald = 29; 
        } else {
            totald = 28; 
        }
    }
    return totald;
 }

 function fc_formatToken(date, token) {
    var command = token.substring(0, 1);
    if (command == 'y' || command == 'Y') {
        if (token.length == 2) { return fc_zeroPad(date.getFullYear() % 100); }
        if (token.length == 4) { return date.getFullYear(); } 
    }
    if (command == 'd' || command == 'D') {
        if (token.length == 2) { return fc_zeroPad(date.getDate()); }
    }
    if (command == 'm' || command == 'M') {
        if (token.length == 2) { return fc_zeroPad(date.getMonth() + 1); }
        if (token.length == 3) { return fc_months[date.getMonth()]; } 
    }
    return token;
 }

 /**
  * Reads one token of the format (YYYY, MM, DD...) from the value into parts
  * ({year, month, day}, month counted from 0).
  */
 function fc_parseToken(parts, token, value, start) {
    var command = token.substring(0, 1);
    var v;
    if (command == 'y' || command == 'Y') {
        if (token.length == 2) { 
            v = parseInt(value.substring(start, start + 2), 10);
            parts.year = v < 70 ? 2000 + v : 1900 + v;
        }
        if (token.length == 4) { parts.year = parseInt(value.substring(start, start + 4), 10); }
    }
    if (command == 'd' || command == 'D') {
        if (token.length == 2) { parts.day = parseInt(value.substring(start, start + 2), 10); }
    }
    if (command == 'm' || command == 'M') {
        if (token.length == 2) { parts.month = parseInt(value.substring(start, start + 2), 10) - 1; }
        if (token.length == 3) { 
            v = value.substring(start, start + 3);
            var i;
            for (i = 0; i < fc_months.length; i++) {
                if (fc_months[i].toUpperCase() == v.toUpperCase()) { parts.month = i; }
            }
        } 
    }
 }

 /**
  * The date of year, month (from 0) and day, with the day kept inside the month (a 31
  * read for a 30-day month gives its last day instead of the 1st of the next).
  */
 function fc_buildDate(year, month, day) {
    var lastDay = new Date(year, month + 1, 0).getDate();
    return new Date(year, month, Math.min(day, lastDay));
 }

 function fc_zeroPad(num) {
    if (num < 10) { return '0' + num; }
    return num;
 }

function fc_getObj(id) {
    if (fc_ie) { return document.all[id]; } 
    else { return document.getElementById(id);	}
}

  function fc_setFieldValue(field, value) {
            if (field.type.substring(0,6) == 'select') {
                    var i;
                    for (i = 0; i < field.options.length; i++) {
                            if (fc_equals(field.options[i].value, value)) {
                                    field.selectedIndex = i;
                            }
                    }
            } else {
                    field.value = value;
            }
  }

  function fc_getFieldValue(field) {
            if (field.type.substring(0,6) == 'select') {
                    return field.options[field.selectedIndex].value;
            } else {
                    return field.value;
            }
  }

  function fc_equals(val1, val2) {
        if (val1 == val2) return true;      		
        if (1 * val1 == 1 * val2) return true;
        return false;
  }
