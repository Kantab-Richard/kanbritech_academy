<h2>Understand the topic</h2>
<p>Input attributes express constraints and hints. required requests a value, minlength and maxlength constrain suitable text inputs, min and max constrain compatible numeric or date types, and pattern defines a text pattern. readonly values can be submitted, while disabled controls are normally excluded. Validation messages and date formats vary by browser and locale.</p>
<h2>Worked example</h2>
<pre><code>&lt;form id=&quot;code-form&quot;&gt;
&lt;label for=&quot;member-code&quot;&gt;Member code: three uppercase letters&lt;/label&gt;
&lt;input id=&quot;member-code&quot; name=&quot;member_code&quot; pattern=&quot;[A-Z]{3}&quot; minlength=&quot;3&quot; maxlength=&quot;3&quot; required aria-describedby=&quot;code-help&quot;&gt;
&lt;p id=&quot;code-help&quot;&gt;For example, ABC.&lt;/p&gt;&lt;button type=&quot;submit&quot;&gt;Check code&lt;/button&gt;
&lt;/form&gt;&lt;p id=&quot;code-result&quot; role=&quot;status&quot;&gt;&lt;/p&gt;
&lt;script&gt;document.querySelector(&quot;#code-form&quot;).addEventListener(&quot;submit&quot;, e =&gt; { e.preventDefault(); document.querySelector(&quot;#code-result&quot;).textContent = &quot;The code matches the requested format.&quot;; });&lt;/script&gt;</code></pre>
<p>The text instruction explains the pattern in words. A successful browser validation checks format, not whether that member code exists in a database.</p>
<h2>Practice</h2>
<p>Create a required integer quantity from one to ten.</p>
<details><summary>Show a suggested answer</summary><pre><code>&lt;input name=&quot;quantity&quot; type=&quot;number&quot; min=&quot;1&quot; max=&quot;10&quot; step=&quot;1&quot; required&gt;</code></pre></details>
<h2>Common mistake</h2>
<p>Client-side validation can be bypassed. Repeat all important validation on the server, including authorization and allowed values.</p>
<p><a href="https://developer.mozilla.org/en-US/docs/Web/HTML" target="_blank" rel="noopener noreferrer">HTML documentation</a></p>
