var funcDefined = function(e) {
    return "function" == typeof e
}, readyDOM = function(e) {
    "loading" !== document.readyState ? e() : document.addEventListener("DOMContentLoaded", e)
};

getRandomInt = function (min, max) {
  return Math.floor(Math.random() * (max - min)) + min;
};

ShowOverlay = function () {
  $('<div class="jqmOverlay waiting"></div>').appendTo("body");
};

HideOverlay = function () {
  $(".jqmOverlay").detach();
};

function throttle(f, t) {
  let throttled, saveThis, saveArgs;
  const wrapper = function () {
    if (throttled) {
      saveThis = this;
      saveArgs = arguments;
      return;
    }
    throttled = true;
    f.apply(this, arguments);
    setTimeout(function () {
      throttled = false;
      if (saveArgs) {
        wrapper.apply(saveThis, saveArgs);
        saveThis = saveArgs = null;
      }
    }, t);
  };
  return wrapper;
}

function debounce(f, t) {
  return function (args) {
    var previousCall = this.lastCall;
    this.lastCall = Date.now();
    if (previousCall && this.lastCall - previousCall <= t) {
      clearTimeout(this.lastCallTimer);
    }
    this.lastCallTimer = setTimeout(function () {
      f(args);
    }, t);
  };
}

window.addEventListener("popstate", function (event) {
  if (typeof startActions == "function") {
    setTimeout(startActions, 500);
  }
});

typeofExt = function (item) {
  const _toString = Object.prototype.toString;
  return _toString.call(item).slice(8, -1).toLowerCase();
};

function onLoadjqm(name, hash, _this) {
  BX.Aspro?.xPopover?.hide();
  BX.Aspro?.Map?.closeFullscreenMap();

  if (hash.c.noOverlay === undefined || (hash.c.noOverlay !== undefined && !hash.c.noOverlay)) {
    $("body").addClass("jqm-initied");
  }

  $("body").addClass("swipeignore");

  if (typeof $(hash.t).data("ls") !== " undefined" && $(hash.t).data("ls")) {
    var ls = $(hash.t).data("ls"),
      ls_timeout = 0,
      v = "";

    if ($(hash.t).data("ls_timeout")) ls_timeout = $(hash.t).data("ls_timeout");

    ls_timeout = ls_timeout ? Date.now() + ls_timeout * 1000 : "";

    if (typeof localStorage !== "undefined") {
      var val = localStorage.getItem(ls);
      try {
        v = JSON.parse(val);
      } catch (e) {
        v = val;
      }
      if (v != null) {
        localStorage.removeItem(ls);
      }
      v = {};
      v["VALUE"] = "Y";
      v["TIMESTAMP"] = ls_timeout; // default: seconds for 1 day

      localStorage.setItem(ls, JSON.stringify(v));
    } else {
      var val = $.cookie(ls);
      if (!val) $.cookie(ls, "Y", { expires: ls_timeout }); // default: seconds for 1 day
    }

    var dopClasses = hash.w.find(".marketing-popup").data("classes");
    if (dopClasses) {
      hash.w.addClass(dopClasses);
    }
  }

  //update show password
  //show password eye
  if (hash.w.hasClass("auth_frame")) {
    hash.w.find(".form-group:not(.eye-password-ignore) [type=password]").each(function (item) {
      let inputBlock = $(this).closest(".input");
      if (inputBlock.length) {
        inputBlock.addClass("eye-password");
      } else {
        let labelBlock = passBlock.find(".label_block");
        let passBlock = $(this).closest(".form-group");
        if (labelBlock.length) {
          labelBlock.addClass("eye-password");
        } else {
          passBlock.addClass("eye-password");
        }
      }
    });
  }
  $.each($(hash.t).get(0).attributes, function (index, attr) {
    if (/^data\-autoload\-(.+)$/.test(attr.nodeName)) {
      var key = attr.nodeName.match(/^data\-autoload\-(.+)$/)[1];
      var el = $('input[name="' + key.toUpperCase() + '"]');
      if (!el.length) {
        //is form block
        el = $('input[data-sid="' + key.toUpperCase() + '"]');
      }

      var value = $(hash.t).data("autoload-" + key);
      value = value.toString().replace(/%99/g, "\\"); // replace symbol \

      el.val(BX.util.htmlspecialcharsback(value)).attr("readonly", "readonly");
      el.closest(".form-group").addClass("input-filed");
      el.attr("title", el.val());
    }
  });

  //show gift block
  if (hash.w.hasClass("send_gift_frame")) {
    let imgHtml, priceHtml, propsHtml;
    imgHtml = priceHtml = propsHtml = '';

    if ($('.detail-gallery-big link[itemprop="image"]').length) {
      imgHtml = '<img class="image-rounded-x" src="' + $('.detail-gallery-big link[itemprop="image"]').attr('href') + '" alt="" title="" />';
    }

    if ($('.catalog-detail__buy-block .price__new').length) {
      priceHtml = '<div class="item-block-info__price color_222 fw-500">' + $('.catalog-detail__buy-block .price__new-val').text() + '</div>';
    }

    if ($('.catalog-block__offers .sku-props__item').length) {
      propsHtml = '<div class="item-block-info__props font_13">';
      $('.catalog-block__offers .sku-props__item').each(function() {
        propsHtml += '<div class="item-block-info__props-item">' + $(this).find('.sku-props__title').text() + '</div>';
      })
      propsHtml += '</div>';
    }

    $(
      '<div class="popup__item-block">' +
        '<div class="popup__item-block-info bordered outer-rounded-x grid-list gap gap--16">' +
            '<div class="item-block-info__image grid-list__item">' + imgHtml + '</div>' +
            '<div class="item-block-info__text grid-list__item">' +
              '<div class="name color_222 font_14">' + $("h1").text() + '</div>' +
              priceHtml +
              propsHtml +
            '</div>' +
        '</div>' +
      '</div>'
    ).prependTo(hash.w.find(".form-body"));
  }
  if (hash.c.noOverlay === undefined || (hash.c.noOverlay !== undefined && !hash.c.noOverlay)) {
    $("body").css({ overflow: "hidden", height: "100vh" });
    hash.w.closest("#popup_iframe_wrapper").css({ "z-index": 3000, display: "flex" });
  }

  var eventdata = { action: "loadForm" };
  BX.onCustomEvent("onCompleteAction", [eventdata, $(hash.t)[0]]);

  if ($(hash.t).data("autohide")) {
    $(hash.w).data("autohide", $(hash.t).data("autohide"));
  }

  if ($(hash.t).data("autoshow")) {
    eval($(hash.t).data("autoshow"));
  }

  if (name == "order_product") {
    if ($(hash.t).data("product")) {
      $('input[name="PRODUCT"]').closest(".form-group").addClass("input-filed");
      $('input[name="PRODUCT"]')
        .val($(hash.t).data("product"))
        .attr("readonly", "readonly")
        .attr("title", $('input[name="PRODUCT"]').val());
    }
  }
  if (name == "question") {
    if ($(hash.t).data("product")) {
      $('input[name="NEED_PRODUCT"]').closest(".form-group").addClass("input-filed");
      $('input[name="NEED_PRODUCT"]')
        .val($(hash.t).data("product"))
        .attr("readonly", "readonly")
        .attr("title", $('input[name="NEED_PRODUCT"]').val());
    }
  }

  var needScrollbar = true;

  hash.w.addClass("show").css({ opacity: 1 });
  if(needScrollbar)
    hash.w.find(">div").addClass("scrollbar");
}

function onHidejqm(name, hash) {
  if ($(hash.w).data("autohide")) {
    eval($(hash.w).data("autohide"));
  }

  // hash.w.css('opacity', 0).hide();
  hash.w.animate({ opacity: 0 }, 200, function () {
    // hash.w.removeClass("scroll-init srollbar-custom").mCustomScrollbar("destroy");
    hash.w.hide();
    hash.w.empty();
    hash.o.remove();
    hash.w.removeClass("show");
    hash.w.removeClass("success");

    if (!hash.w.closest("#popup_iframe_wrapper").find(".jqmOverlay").length) {
      $("body").css({ overflow: "", height: ""});
      hash.w.closest("#popup_iframe_wrapper").css({ "z-index": "", display: "" });
    }

    if (window.matchMedia("(max-width: 991px)").matches) {
      $("body").removeClass("all_viewed");
    }
    if (!$(".jqmOverlay:not(.mobp)").length || $(".jqmOverlay.waiting").length) {
      $("body").removeClass("jqm-initied");
    }

    $("body").removeClass("swipeignore");
    $("body").removeClass("overflow-block");

    if (name == "fast_view") {
      $(".fast_view_popup").remove();

      var navButtons = hash.w.closest("#popup_iframe_wrapper").find(".navigation-wrapper-fast-view");
      navButtons.remove();
    }

    if (name == 'ocb') {
      hash.w.removeClass('compact');
    }

    if (name == "stores") {
      window.GLOBAL_arMapObjects = {};
    }
  });
}

$.fn.jqmEx = function (onLoad, onHide) {
  $(this).each(function () {
    let $this = $(this);
    let name = $this.data("name");
    name = typeof name === "undefined" || !name.length ? "noname" : name;

    let paramsStr = "";
    let trigger = $this;

    // trigger attrs and params
    $.each($this.get(0).attributes, function (index, attr) {
      var attrName = attr.nodeName;
      var attrValue = $this.attr(attrName);
      if (/^data\-param\-(.+)$/.test(attrName)) {
        var key = attrName.match(/^data\-param\-(.+)$/)[1];
        paramsStr += key + "=" + attrValue.replace(/ /g, '+') + "&";
      }
    });

    // popup url
    let script = "/ajax/form.php";
    if (name == "auth") {
      script += "?" + paramsStr + "auth=Y";
    } else {
      script += "?" + paramsStr;
    }

    // ext frame class
    let extClass = "";
    if ($this.closest("#fast_view_item").length) {
      extClass = "fast_view_popup";
    }

    // use overlay?
    var noOverlay = $this.data("noOverlay") == "Y";

    // call counter
    if (typeof $.fn.jqmEx.counter === "undefined") {
      $.fn.jqmEx.counter = 0;
    } else {
      ++$.fn.jqmEx.counter;
    }

    // unique frame to each trigger
    if (noOverlay) {
      var frame = $(
        '<div class="' +
          name +
          "_frame " +
          extClass +
          ' jqmWindow jqmWindow--mobile-fill popup" data-popup="' +
          $.fn.jqmEx.counter +
          '"></div>'
      ).appendTo("body");
    } else {
      var frame = $(
        '<div class="' +
          name +
          "_frame " +
          extClass +
          ' jqmWindow jqmWindow--mobile-fill popup" data-popup="' +
          $.fn.jqmEx.counter +
          '"></div>'
      ).appendTo("#popup_iframe_wrapper");
    }

    frame.jqm({
      ajax: script,
      trigger: trigger,
      noOverlay: noOverlay,
      onLoad: function (hash) {
        onLoadjqm(name, hash, $this);

        if (typeof onLoad === 'function') {
          onLoad(name, hash, $this);
        }
      },
      onHide: function (hash) {
        onHidejqm(name, hash, $this);

        if (typeof onHide === 'function') {
          onHide(name, hash, $this);
        }
      },
    });
  });
};

BX.addCustomEvent('onSubmitForm', function (eventdata) {
	try {
		
		if (
      typeof eventdata === 'object' &&
      eventdata &&
      eventdata.form
    ) {
      if (!(eventdata.form instanceof Node)) {
        eventdata.form = eventdata.form[0];
      }

      (new Promise((resolve, reject) => {
        if (BX.Impro?.Captcha) {
          BX.Impro.Captcha.onSubmit(eventdata).then((result) => {
            resolve(result);
          }).catch((e) => {
            reject(e);
          });

          return;
        }

        resolve(true);
      })).then((result) => {
        if (result) {
          eventdata.form.submit();
          if (eventdata.form.closest('[data-form-wrap]')) {
            eventdata.form.closest('[data-form-wrap]').classList.add('sending');
          }
        }
      });
		}
	}
	catch (e) {
		console.error(e);
	}
});

$(function(){
	$(document).on("keydown", function (e) {
		if (e.keyCode == 27) {
		  if ($(".jqmWindow.show").length) $(".jqmWindow.show:last").jqmHide();
		}
	  });
	  
	$(document).on("click", '*[data-event="jqm"]', function (e) {
		e.preventDefault();
		e.stopPropagation();
		if (!$(this).hasClass("clicked")) {
		  $(this).addClass("clicked");
		  $(this).jqmEx();
		  $(this).trigger("click");
		}
	  });
	  $(".animate-load").on("click", function (e) {
		$(this).parent().addClass("loadings");
	  });
	  
	  BX.addCustomEvent("onCompleteAction", function (eventdata, _this) {
		try {
		  if (eventdata.action === "loadForm") {
			$(_this).parent().removeClass("loadings");
			$(_this).removeClass("clicked");
		  } else if (eventdata.action === "loadBasket") {
		  } else if (eventdata.action === "loadRSS") {
		  } else if (eventdata.action === "jsLoadBlock") {

		  } else if (eventdata.action === "ajaxContentLoaded") {
		  }
		} catch (e) {
		  console.error(e);
		}
	  });

	  BX.addCustomEvent(window, "onAjaxSuccess", function (e) {
		if (e != "OK") {
		}
	  });
	/*const dynamicMask = IMask(
      document.getElementById('INLINE_CONTACT'),
      {
        mask: [
          {
            mask: '+{7} (000) 000-00-00'
          },
          {
            mask: /^\S*@?\S*$/
          }
        ]
      }
    ).on('accept', function() {
      // document.getElementById('dynamic-value').innerHTML = dynamicMask.masked.unmaskedValue || '-';
    });*/
	
	$.extend($.validator.messages, {
		required: BX.message("JS_REQUIRED"),
		email: BX.message("JS_FORMAT"),
		equalTo: BX.message("JS_PASSWORD_COPY"),
		minlength: BX.message("JS_PASSWORD_LENGTH"),
		remote: BX.message("JS_ERROR"),
	});
	
	$.validator.addMethod(
		"regexp",
		function (value, element, regexp) {
		var re = new RegExp(regexp);
			return this.optional(element) || re.test(value);
		},
		BX.message("JS_FORMAT")
	);
	
	$.validator.addMethod(
	  "captcha",
	  function (value, element, params) {
		let $sid = $(element).closest("form").find('input[name="captcha_sid"]');
		if (!$sid.length) {
		  $sid = $(element).closest("form").find('input[name="captcha_code"]');
		}

		let sid = $sid.val();
		
		return $.validator.methods.remote.call(this, value, element, {
		  url: arSiteOptions["SITE_DIR"] + "ajax/check-captcha.php",
		  type: "post",
		  data: {
			captcha_word: value,
			captcha_sid: sid,
		  },
		});
	  },
	  BX.message("JS_ERROR")
	);
	
	$.validator.addMethod(
	  "recaptcha",
	  function (value, element, param) {
		if (BX.Kdelo?.Captcha) {
		  return BX.Kdelo.Captcha.validate(element);
		}

		return true;
	  },
	  BX.message("JS_RECAPTCHA_ERROR")
	);
	
	$.validator.addClassRules({
	confirm_password: {
	  equalTo: "input.password",
	  minlength: 6,
	},
	password: {
	  minlength: 6,
	},
	captcha: {
	  captcha: "",
	},
	recaptcha: {
	  recaptcha: "",
	},
  });
  
  $.validator.setDefaults({
	  highlight: function (element) {
		$(element).parent().addClass("error");
	  },
	  unhighlight: function (element) {
		$(element).parent().removeClass("error");
	  },
	  errorPlacement: function (error, element) {
		let afterThis = $(element[0].closest('.uploader') || element[0].closest('.iti') || element[0]);
		error.insertAfter(afterThis);
	  },
	});
});